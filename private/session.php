
<?php

class DatabaseSessionHandler implements
    SessionHandlerInterface,
    SessionUpdateTimestampHandlerInterface
{
    public function __construct(
        private PDO $db
    ) {}

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->db->prepare(
            "SELECT session_data FROM app_sessions
             WHERE session_id = ? AND last_activity >= ?"
        );

        $stmt->execute([$id, time() - 3600]);
        $data = $stmt->fetchColumn();

        return $data === false ? '' : (string)$data;
    }

    public function write(string $id, string $data): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO app_sessions
             (session_id, session_data, last_activity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
             session_data = VALUES(session_data),
             last_activity = VALUES(last_activity)"
        );

        return $stmt->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM app_sessions WHERE session_id = ?"
        );

        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->db->prepare(
            "DELETE FROM app_sessions WHERE last_activity < ?"
        );

        $stmt->execute([time() - $max_lifetime]);

        return $stmt->rowCount();
    }

    public function validateId(string $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM app_sessions
             WHERE session_id = ? AND last_activity >= ?"
        );

        $stmt->execute([$id, time() - 3600]);

        return (bool)$stmt->fetchColumn();
    }

    public function updateTimestamp(
        string $id,
        string $data
    ): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE app_sessions
             SET last_activity = ?
             WHERE session_id = ?"
        );

        return $stmt->execute([time(), $id]);
    }
}
