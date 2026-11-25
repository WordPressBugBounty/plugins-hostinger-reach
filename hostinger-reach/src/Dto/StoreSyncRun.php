<?php

namespace Hostinger\Reach\Dto;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class StoreSyncRun {
    public const STATUS_RUNNING   = 'running';
    public const STATUS_STOPPED   = 'stopped';
    public const STATUS_COMPLETED = 'completed';

    private string $run_id;
    private string $phase;
    private int $started_at;
    private string $status;
    private string $store_uuid;
    private int $last_id;
    private int $attempts;
    private int $completed_at;
    private int $updated_at;

    public function __construct( string $run_id, string $phase, int $started_at, string $status = self::STATUS_RUNNING ) {
        $this->run_id       = $run_id;
        $this->phase        = $phase;
        $this->started_at   = $started_at;
        $this->status       = $status;
        $this->store_uuid   = '';
        $this->last_id      = 0;
        $this->attempts     = 0;
        $this->completed_at = 0;
        $this->updated_at   = $started_at;
    }

    public static function from_array( array $data ): self {
        $run = new self( (string) ( $data['run_id'] ?? '' ), (string) ( $data['phase'] ?? '' ), (int) ( $data['started_at'] ?? 0 ), (string) ( $data['status'] ?? '' ) );

        $run->store_uuid   = (string) ( $data['store_uuid'] ?? '' );
        $run->last_id      = (int) ( $data['last_id'] ?? 0 );
        $run->attempts     = (int) ( $data['attempts'] ?? 0 );
        $run->completed_at = (int) ( $data['completed_at'] ?? 0 );
        $run->updated_at   = (int) ( $data['updated_at'] ?? 0 );

        return $run;
    }

    public function to_array(): array {
        return array(
            'run_id'       => $this->run_id,
            'phase'        => $this->phase,
            'started_at'   => $this->started_at,
            'status'       => $this->status,
            'store_uuid'   => $this->store_uuid,
            'last_id'      => $this->last_id,
            'attempts'     => $this->attempts,
            'completed_at' => $this->completed_at,
            'updated_at'   => $this->updated_at,
        );
    }

    public function get_run_id(): string {
        return $this->run_id;
    }

    public function get_phase(): string {
        return $this->phase;
    }

    public function get_started_at(): int {
        return $this->started_at;
    }

    public function get_store_uuid(): string {
        return $this->store_uuid;
    }

    public function get_last_id(): int {
        return $this->last_id;
    }

    public function get_attempts(): int {
        return $this->attempts;
    }

    public function get_completed_at(): int {
        return $this->completed_at;
    }

    public function get_updated_at(): int {
        return $this->updated_at;
    }

    public function is_running(): bool {
        return $this->status === self::STATUS_RUNNING;
    }

    public function is_completed(): bool {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function matches( string $run_id ): bool {
        return $this->is_running() && $run_id !== '' && $run_id === $this->run_id;
    }

    public function attach_store( string $store_uuid ): void {
        $this->store_uuid = $store_uuid;
        $this->attempts   = 0;
    }

    public function advance( int $item_id ): void {
        $this->last_id  = $item_id;
        $this->attempts = 0;
    }

    public function move_to_phase( string $phase ): void {
        $this->phase   = $phase;
        $this->last_id = 0;
    }

    public function record_failure(): int {
        return ++$this->attempts;
    }

    public function complete(): void {
        $this->status       = self::STATUS_COMPLETED;
        $this->completed_at = time();
    }

    public function stop(): void {
        $this->status = self::STATUS_STOPPED;
    }

    public function touch(): void {
        $this->updated_at = time();
    }
}
