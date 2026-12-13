<?php

class TimeSlot extends BaseModel
{
    protected static string $table = 'time_slots';
    protected static array $columns = ['start_time', 'end_time'];
    protected static string $defaultSort = 'start_time ASC';

    protected static function toDb(array $data): array
    {
        return [
            'start_time' => trim((string) ($data['startTime'] ?? '')),
            'end_time'   => trim((string) ($data['endTime'] ?? '')),
        ];
    }

    protected static function mapRow(array $row): array
    {
        return [
            'id'        => (string) $row['id'],
            'startTime' => $row['start_time'],
            'endTime'   => $row['end_time'],
            'createdAt' => $row['created_at'] ?? null,
            'updatedAt' => $row['updated_at'] ?? null,
        ];
    }
}
