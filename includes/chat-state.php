<?php

function createEmptyChatState(): array
{
    return [
        'conversation' => [],
        'collected_data' => new stdClass(),
        'last_request_id' => null,
    ];
}

function decodeChatState(string $json): ?array
{
    $state = json_decode($json, true);

    if (
        !is_array($state)
        || !isset($state['conversation'])
        || !is_array($state['conversation'])
        || !isset($state['collected_data'])
        || !is_array($state['collected_data'])
        || !array_key_exists('last_request_id', $state)
        || ($state['last_request_id'] !== null && !is_string($state['last_request_id']))
    ) {
        return null;
    }

    foreach ($state['conversation'] as $message) {
        if (
            !is_array($message)
            || !in_array($message['role'] ?? null, ['user', 'model'], true)
            || !is_string($message['text'] ?? null)
        ) {
            return null;
        }
    }

    return $state;
}

function encodeChatState(array $state): string
{
    return json_encode(
        $state,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
}

function deleteExpiredChatSessions(PDO $pdo, int $userId): void
{
    $deleteInProgress = $pdo->prepare(
        "DELETE FROM chat_sessions
         WHERE user_id = ? AND status = 'in_progress'
           AND updated_at < DATE_SUB(NOW(), INTERVAL 90 DAY)"
    );
    $deleteInProgress->execute([$userId]);

    $deleteCompleted = $pdo->prepare(
        "DELETE FROM chat_sessions
         WHERE user_id = ? AND status = 'completed'
           AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
    );
    $deleteCompleted->execute([$userId]);
}
