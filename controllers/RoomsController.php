<?php
class RoomsController extends Controller {
    protected string $page = 'rooms';
    protected string $title = 'Ressources | TUNIQUEST';

    public function index(): void {
        $all = (new Resource())->getAll();

        $types = array_unique(array_column($all, 'type'));
        sort($types);

        $get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $filters = [
            'type'      => in_array($get('type'), $types, true) ? $get('type') : '',
            'q'         => mb_substr($get('q'), 0, 100),
            'max_price' => is_numeric($get('max_price')) ? max(0, (float)$get('max_price')) : null,
            'available' => $get('available') === '1',
        ];

        $needle = $this->normalize($filters['q']);
        $resources = array_filter($all, function (array $r) use ($filters, $needle): bool {
            if ($filters['type'] !== '' && $r['type'] !== $filters['type']) {
                return false;
            }
            if ($needle !== '' && !str_contains($this->normalize($r['name'] . ' ' . $r['type'] . ' ' . $r['description']), $needle)) {
                return false;
            }
            if ($filters['max_price'] !== null && (float)$r['price'] > $filters['max_price']) {
                return false;
            }
            return !$filters['available'] || ($r['status'] === 'Disponible' && (int)$r['available_now'] > 0);
        });

        $this->render('rooms', ['resources' => array_values($resources), 'types' => $types, 'filters' => $filters]);
    }

    /** Minuscules sans accents : « hote » trouve « Hôtes ». */
    private function normalize(string $v): string {
        return strtr(mb_strtolower($v), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
    }
}
