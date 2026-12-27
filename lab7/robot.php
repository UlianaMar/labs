<?php
declare(strict_types=1);

require_once __DIR__ . '/maze.php';

// 0 — север, 1 — восток, 2 — юг, 3 — запад
const DIRS = [[-1, 0], [0, 1], [1, 0], [0, -1]];

function turnDir(int $dir, int $turn): int
{
    return (($dir + $turn) % 4 + 4) % 4;
}

function canStep(array $map, int $r, int $c): bool
{
    if ($r < 0 || $r >= count($map)) {
        return false;
    }
    if ($c < 0 || $c >= strlen($map[0])) {
        return false;
    }
    return $map[$r][$c] !== '#';
}

function rightHand(array $maze): array
{
    $map = $maze['map'];
    $goal = $maze['goal'];
    $pos = $maze['start'];
    $dir = 1; // старт с направлением на восток (вправо)

    $path = [$pos];
    $seen = [];
    $checks = 0;

    while (true) {
        if ($pos === $goal) {
            return [
                'status' => 'found',
                'path' => $path,
                'length' => count($path) - 1,
                'checks' => $checks,
            ];
        }

        $state = $pos[0] . ',' . $pos[1] . ',' . $dir;
        if (isset($seen[$state])) {
            return [
                'status' => 'cycle',
                'path' => $path,
                'length' => count($path) - 1,
                'checks' => $checks,
            ];
        }
        $seen[$state] = true;

        // Правило правой руки: направо (+1), прямо (0), налево (-1), назад (+2)
        $moved = false;
        foreach ([1, 0, -1, 2] as $turn) {
            $newDir = turnDir($dir, $turn);
            $nr = $pos[0] + DIRS[$newDir][0];
            $nc = $pos[1] + DIRS[$newDir][1];
            $checks++;

            if (canStep($map, $nr, $nc)) {
                $pos = [$nr, $nc];
                $dir = $newDir;
                $path[] = $pos;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return [
                'status' => 'trapped',
                'path' => $path,
                'length' => count($path) - 1,
                'checks' => $checks,
            ];
        }
    }
}

function printResult(string $title, array $res): void
{
    echo "=== {$title} ===\n";
    echo "Статус: {$res['status']}\n";
    echo "Длина пути: {$res['length']}\n";
    echo "Проверок соседей: {$res['checks']}\n";
    echo "Путь: " . json_encode($res['path']) . "\n\n";
}

// Карта B — коридор с поворотами
$mapB = [
    '########',
    '#S...#.#',
    '#.##.#.#',
    '#....#.#',
    '########',
];

// Карта D — цель внутри комнаты
$mapD = [
    '########',
    '#S...#.#',
    '#.#..#.#',
    '#...G#.#',
    '#.#..#.#',
    '########',
];

// Вариант 2
$variant2 = [
    '##########',
    '#S...#...#',
    '#.##..#..#',
    '#..G.#...#',
    '#....#...#',
    '##########',
];

// Карта E — без внешних стен
$mapE = [
    'S...G',
];

foreach ([
    'B (коридор с поворотами)' => $mapB,
    'D (цель внутри комнаты)' => $mapD,
    'Вариант 2' => $variant2,
    'E (без внешних стен)' => $mapE,
] as $name => $lines) {
    $maze = parseMaze($lines);
    printResult("Правая рука — {$name}", rightHand($maze));
    printResult("BFS — {$name}", bfs($maze));
}

// Проверка некорректных входов (F)
$badInputs = [
    'пустой ввод' => [],
    'разная длина строк' => ['###', '#S#', '#####', '#G#'],
    'отсутствует G' => ['###', '#S.', '###'],
    'два S' => ['#####', '#SSG#', '#####'],
    'неизвестный символ' => ['#####', '#SXG#', '#####'],
];

echo "=== Проверка некорректных входов ===\n";
foreach ($badInputs as $label => $lines) {
    try {
        parseMaze($lines);
        echo "{$label}: ошибка не обнаружена\n";
    } catch (InvalidArgumentException $e) {
        echo "{$label}: {$e->getMessage()}\n";
    }
}
