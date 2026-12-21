<?php

declare(strict_types=1);

namespace AsimCreative\SettingsDb;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;

/**
 * Reads and writes typed settings. All rows are loaded with one query,
 * kept under a single cache key and memoised for the current request.
 * Every write clears both.
 *
 * @phpstan-type SettingRecord array{value: ?string, type: string, group: ?string}
 */
class SettingsManager
{
    /**
     * @var array<string, SettingRecord>|null
     */
    private ?array $records = null;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly ConnectionResolverInterface $db,
        private readonly CacheFactory $cache,
        private readonly StringEncrypter $encrypter,
        private readonly array $config = [],
    ) {}

    /**
     * Get a setting, or the default when it does not exist. A Closure
     * default is only called when it is needed.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $record = $this->records()[$key] ?? null;

        if ($record === null) {
            return value($default);
        }

        return SettingType::from($record['type'])->decode($record['value'], $this->encrypter);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->records());
    }

    /**
     * Store one setting, or many when given an array of key => value pairs.
     *
     * The type is taken from $type, then from the "casts" config, then
     * inferred from the value (null is always stored as null). The group
     * defaults to the key prefix.
     *
     * @param  string|array<string, mixed>  $key
     */
    public function set(string|array $key, mixed $value = null, ?string $group = null, SettingType|string|null $type = null): void
    {
        $values = is_array($key) ? $key : [$key => $value];
        $now = Carbon::now();
        $rows = [];

        foreach ($values as $name => $item) {
            $name = (string) $name;
            $cast = $this->resolveType($name, $item, $type);

            $rows[] = [
                'key' => $name,
                'group' => $group ?? $this->groupFromKey($name),
                'type' => $cast->value,
                'value' => $cast->encode($item, $this->encrypter),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            $this->query()->upsert($rows, ['key'], ['group', 'type', 'value', 'updated_at']);
        }

        $this->flushCache();
    }

    /**
     * Delete one or more settings.
     *
     * @param  string|array<int, string>  $keys
     */
    public function forget(string|array $keys): void
    {
        $this->query()->whereIn('key', (array) $keys)->delete();

        $this->flushCache();
    }

    /**
     * Every setting as key => value, sorted by key.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $values = [];

        // PHP turns array keys such as "2026" into integers.
        foreach (array_keys($this->records()) as $key) {
            $values[$key] = $this->get((string) $key);
        }

        return $values;
    }

    /**
     * Every setting in a group as key => value, sorted by key.
     *
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $values = [];

        foreach ($this->records() as $key => $record) {
            if ($record['group'] === $group) {
                $values[$key] = $this->get((string) $key);
            }
        }

        return $values;
    }

    /**
     * The distinct group names in use, sorted.
     *
     * @return list<string>
     */
    public function groups(): array
    {
        $groups = array_values(array_unique(array_filter(
            array_column($this->records(), 'group'),
            static fn (?string $group): bool => $group !== null,
        )));

        sort($groups);

        return $groups;
    }

    /**
     * The stored type of a setting, or null when it does not exist.
     */
    public function typeOf(string $key): ?SettingType
    {
        $record = $this->records()[$key] ?? null;

        return $record === null ? null : SettingType::from($record['type']);
    }

    /**
     * The raw rows (encoded value, type and group) keyed by setting key.
     *
     * @return array<string, SettingRecord>
     */
    public function records(): array
    {
        return $this->records ??= $this->loadRecords();
    }

    /**
     * Drop the cached copy so the next read goes to the database.
     */
    public function flushCache(): void
    {
        $this->records = null;

        if ($this->cacheEnabled()) {
            $this->cacheStore()->forget($this->cacheKey());
        }
    }

    public function cacheKey(): string
    {
        return (string) ($this->config['cache']['key'] ?? 'settings-db.all');
    }

    /**
     * @return array<string, SettingRecord>
     */
    private function loadRecords(): array
    {
        if (! $this->cacheEnabled()) {
            return $this->fetchRecords();
        }

        $ttl = $this->config['cache']['ttl'] ?? null;

        return $ttl === null
            ? $this->cacheStore()->rememberForever($this->cacheKey(), fn (): array => $this->fetchRecords())
            : $this->cacheStore()->remember($this->cacheKey(), (int) $ttl, fn (): array => $this->fetchRecords());
    }

    /**
     * @return array<string, SettingRecord>
     */
    private function fetchRecords(): array
    {
        $records = [];

        foreach ($this->query()->orderBy('key')->get(['key', 'value', 'type', 'group']) as $row) {
            $records[(string) $row->key] = [
                'value' => $row->value === null ? null : (string) $row->value,
                'type' => (string) $row->type,
                'group' => $row->group === null ? null : (string) $row->group,
            ];
        }

        return $records;
    }

    private function resolveType(string $key, mixed $value, SettingType|string|null $type): SettingType
    {
        if ($value === null) {
            return SettingType::Null;
        }

        if ($type !== null) {
            return SettingType::fromName($type);
        }

        $configured = $this->config['casts'][$key] ?? null;

        if (is_string($configured) || $configured instanceof SettingType) {
            return SettingType::fromName($configured);
        }

        return SettingType::infer($value);
    }

    private function groupFromKey(string $key): ?string
    {
        if (! ($this->config['group_from_key'] ?? true) || ! str_contains($key, '.')) {
            return null;
        }

        return strstr($key, '.', true) ?: null;
    }

    private function query(): Builder
    {
        return $this->db
            ->connection($this->config['connection'] ?? null)
            ->table((string) ($this->config['table'] ?? 'settings'));
    }

    private function cacheEnabled(): bool
    {
        return (bool) ($this->config['cache']['enabled'] ?? true);
    }

    private function cacheStore(): CacheRepository
    {
        return $this->cache->store($this->config['cache']['store'] ?? null);
    }
}
