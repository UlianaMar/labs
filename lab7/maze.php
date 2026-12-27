<?php
declare(strict_types=1);

function parseMaze(array $lines): array
{
    if (empty($lines)) {
        throw new InvalidArgumentException('Пустая карта');
    }

    $height = count($lines);
    $width = strlen($lines[0]);

    if ($width === 0) {
        throw new InvalidArgumentException('Пустая строка карты');
    }

    $start = null;
    $goal = null;

    foreach ($lines as $r => $line) {
        if (!is_string($line) || strlen($line) !== $width) {
            throw new InvalidArgumentException('Карта должна быть прямоугольной');
        }
        if (preg_match('/[^#.SG]/', $line)) {
            throw new InvalidArgumentException('Недопустимые символы в карте');
        }
        for ($c = 0; $c < $width; $c++) {
            if ($line[$c] === 'S') {
                if ($start !== null) {
                    throw new InvalidArgumentException('Найдено несколько S');
                }
                $start = [$r, $c];
            }
            if ($line[$c] === 'G') {
                if ($goal !== null) {
                    throw new InvalidArgumentException('Найдено несколько G');
                }
                $goal = [$r, $c];
            }
        }
    }

    if ($start === null || $goal === null) {
        throw new InvalidArgumentException('Нужны ровно одна S и одна G');
    }

    return ['map' => $lines, 'start' => $start, 'goal' => $goal];
}

function bfs(array $maze): array
{
    $map = $maze['map'];
    $start = $maze['start'];
    $goal = $maze['goal'];
    $height = count($map);
    $width = strlen($map[0]);

    $queue = [[$start[0], $start[1], [[$start[0], $start[1]]]]];
    $visited = [$start[0] . ',' . $start[1] => true];
    $checks = 0;
    $dirs = [[-1, 0], [1, 0], [0, -1], [0, 1]];

    while (!empty($queue)) {
        [$r, $c, $path] = array_shift($queue);

        if ($r === $goal[0] && $c === $goal[1]) {
            return [
                'status' => 'found',
                'path' => $path,
                'length' => count($path) - 1,
                'checks' => $checks,
            ];
        }

        foreach ($dirs as [$dr, $dc]) {
            $nr = $r + $dr;
            $nc = $c + $dc;
            $checks++;

            if ($nr < 0 || $nr >= $height || $nc < 0 || $nc >= $width) {
                continue;
            }
            if ($map[$nr][$nc] === '#') {
                continue;
            }

            $key = $nr . ',' . $nc;
            if (isset($visited[$key])) {
                continue;
            }

            $visited[$key] = true;
            $newPath = $path;
            $newPath[] = [$nr, $nc];
            $queue[] = [$nr, $nc, $newPath];
        }
    }

    return [
        'status' => 'no path',
        'path' => [],
        'length' => -1,
        'checks' => $checks,
    ];
}
