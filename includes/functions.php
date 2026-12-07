<?php

function jsonResponse(bool $success, string $message, array $data = [], int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function validateCvData(mixed $data): array
{
    if (!is_array($data)) {
        return ['Dữ liệu CV phải là một object JSON.'];
    }

    $errors = [];
    $personal = $data['personal'] ?? null;

    if (!is_array($personal)) {
        $errors[] = 'Trường personal là bắt buộc và phải là object.';
    } else {
        $fullNameValue = $personal['full_name'] ?? '';
        $emailValue = $personal['email'] ?? '';
        $fullName = is_scalar($fullNameValue) ? trim((string) $fullNameValue) : '';
        $email = is_scalar($emailValue) ? trim((string) $emailValue) : '';

        if ($fullName === '') {
            $errors[] = 'Họ tên là bắt buộc.';
        } elseif (mb_strlen($fullName) > 255) {
            $errors[] = 'Họ tên không được vượt quá 255 ký tự.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
    }

    $arrayFields = ['education', 'skills', 'experience', 'projects', 'certificates'];
    foreach ($arrayFields as $field) {
        if (!isset($data[$field]) || !is_array($data[$field])) {
            $errors[] = "Trường {$field} phải là một mảng.";
        }
    }

    if (isset($data['skills']) && is_array($data['skills'])) {
        $hasSkill = false;
        foreach ($data['skills'] as $index => $skill) {
            if (is_scalar($skill)) {
                if (trim((string) $skill) !== '') {
                    $hasSkill = true;
                }
                continue;
            }

            if (!is_array($skill)) {
                $errors[] = "Phần tử skills[{$index}] không hợp lệ.";
                continue;
            }

            $skillName = $skill['name'] ?? '';
            if (!is_scalar($skillName) || trim((string) $skillName) === '') {
                $errors[] = "Tên kỹ năng skills[{$index}] là bắt buộc.";
                continue;
            }

            $hasSkill = true;
            if (isset($skill['level']) && !is_scalar($skill['level'])) {
                $errors[] = "Trường skills[{$index}].level phải là chuỗi.";
            }
        }

        if (!$hasSkill) {
            $errors[] = 'Cần có ít nhất một kỹ năng.';
        }
    }

    $objectArrayFields = [
        'education' => ['school', 'major', 'period', 'gpa'],
        'experience' => ['company', 'position', 'period', 'description'],
        'projects' => ['name', 'description', 'tech_stack', 'period', 'role', 'link'],
        'certificates' => ['name', 'organization', 'year', 'issuer', 'date', 'credential_id'],
    ];

    foreach ($objectArrayFields as $field => $allowedFields) {
        if (!isset($data[$field]) || !is_array($data[$field])) {
            continue;
        }

        foreach ($data[$field] as $index => $item) {
            if (!is_array($item)) {
                $errors[] = "Phần tử {$field}[{$index}] phải là object.";
                continue;
            }

            if ($field === 'projects' && isset($item['tech_stack'])) {
                if (!is_array($item['tech_stack'])) {
                    $errors[] = "Trường {$field}[{$index}].tech_stack phải là một mảng.";
                } else {
                    foreach ($item['tech_stack'] as $techIndex => $technology) {
                        if (!is_scalar($technology)) {
                            $errors[] = "Phần tử {$field}[{$index}].tech_stack[{$techIndex}] phải là chuỗi.";
                        }
                    }
                }
            }

            foreach ($allowedFields as $allowedField) {
                if (isset($item[$allowedField]) && !is_scalar($item[$allowedField]) && $allowedField !== 'tech_stack') {
                    $errors[] = "Trường {$field}[{$index}].{$allowedField} phải là chuỗi.";
                }
            }
        }
    }

    if (isset($data['languages']) && !is_array($data['languages'])) {
        $errors[] = 'Trường languages phải là một mảng.';
    }

    if (isset($data['languages']) && is_array($data['languages'])) {
        foreach ($data['languages'] as $index => $language) {
            if (!is_scalar($language)) {
                $errors[] = "Phần tử languages[{$index}] phải là chuỗi.";
            }
        }
    }

    if (isset($data['objective']) && !is_scalar($data['objective'])) {
        $errors[] = 'Trường objective phải là chuỗi.';
    }

    return $errors;
}