<?php
/** Catalogue « Ressources » : hôtels, restaurants et équipements, avec filtres. */
class RoomsController extends Controller {
    protected string $page = 'rooms';
    protected string $title = 'Ressources | TUNIQUEST';

    private const CATEGORIES = ['hotel' => 'Hôtels', 'restaurant' => 'Restaurants', 'other' => 'Guides et équipements'];

    public function index(): void {
        $items = [];
        foreach ((new Hotel())->getAll() as $h) {
            $items[] = ['category' => 'hotel', 'id' => (int)$h['id'], 'name' => $h['name'], 'city' => $h['city'],
                'stars' => (int)($h['stars'] ?? 0), 'cuisine' => '', 'price' => $h['price_from'] === null ? null : (float)$h['price_from'],
                'text' => $h['description'] ?? '', 'image' => $h['image_url'] ?? '', 'url' => 'index.php?page=hotel&id=' . (int)$h['id']];
        }
        foreach ((new Restaurant())->getAll() as $t) {
            $items[] = ['category' => 'restaurant', 'id' => (int)$t['id'], 'name' => $t['name'], 'city' => $t['city'],
                'stars' => 0, 'cuisine' => (string)($t['cuisine'] ?? ''), 'price' => 0.0,
                'text' => $t['description'] ?? '', 'image' => $t['image_url'] ?? '', 'url' => 'index.php?page=restaurant&id=' . (int)$t['id']];
        }
        foreach ((new Resource())->getAll() as $r) {
            if (!empty($r['hotel_id']) || !empty($r['restaurant_id'])) { continue; }
            $items[] = ['category' => 'other', 'id' => (int)$r['id'], 'name' => $r['name'], 'city' => '', 'stars' => 0, 'cuisine' => '',
                'price' => (float)$r['price'], 'text' => $r['type'] . ' · ' . $r['description'], 'image' => $r['image_url'] ?? '',
                'url' => '', 'bookable' => $r['status'] === 'Disponible', 'soon' => $r['soon']];
        }

        $get = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $cities = array_values(array_unique(array_filter(array_column($items, 'city'))));
        $cuisines = array_values(array_unique(array_filter(array_column($items, 'cuisine'))));
        sort($cities); sort($cuisines);
        $filters = [
            'category'  => isset(self::CATEGORIES[$get('category')]) ? $get('category') : '',
            'q'         => mb_substr($get('q'), 0, 100),
            'city'      => in_array($get('city'), $cities, true) ? $get('city') : '',
            'cuisine'   => in_array($get('cuisine'), $cuisines, true) ? $get('cuisine') : '',
            'stars'     => in_array($get('stars'), ['3', '4', '5'], true) ? (int)$get('stars') : 0,
            'max_price' => is_numeric($get('max_price')) ? max(0, (float)$get('max_price')) : null,
            'available' => $get('available') === '1',
        ];
        $needle = $this->normalize($filters['q']);
        $items = array_values(array_filter($items, function (array $i) use ($filters, $needle): bool {
            return ($filters['category'] === '' || $i['category'] === $filters['category'])
                && (!$filters['available'] || ($i['category'] === 'other' && !$i['soon']))
                && ($needle === '' || str_contains($this->normalize($i['name'] . ' ' . $i['city'] . ' ' . $i['cuisine'] . ' ' . $i['text']), $needle))
                && ($filters['city'] === '' || $i['city'] === $filters['city'])
                && ($filters['cuisine'] === '' || $i['cuisine'] === $filters['cuisine'])
                && ($filters['stars'] === 0 || $i['stars'] >= $filters['stars'])
                && ($filters['max_price'] === null || ($i['price'] !== null && $i['price'] <= $filters['max_price']));
        }));

        $this->render('rooms', ['items' => $items, 'filters' => $filters, 'cities' => $cities,
            'cuisines' => $cuisines, 'categories' => self::CATEGORIES]);
    }

    /** Minuscules sans accents : « hote » trouve « Hôtes ». */
    private function normalize(string $v): string {
        return strtr(mb_strtolower($v), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
        ]);
    }
}
