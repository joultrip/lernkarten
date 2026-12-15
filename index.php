<?php
/*
define('BASE_PATH', __DIR__); //   C:\xampp\htdocs\lernkarten
define('BASE_URL', '/lernkarten');  //   /lernkarten 

echo (BASE_PATH . '<br>');
echo (BASE_URL);
*/

define('ENVIRONMENT', 'local');

if (ENVIRONMENT === 'local') {
    define('BASE_PATH', 'C:/xampp/htdocs/lernkarten');
    define('BASE_URL', '/lernkarten');
    define('PRIVATE_PATH', 'C:/xampp/priv');
} else {
    define('BASE_PATH', '/var/www/lernkarten');
    define('BASE_URL', '/lernkarten');
    define('PRIVATE_PATH', '/var/www/priv/lernkarten');
}

require_once PRIVATE_PATH . '/config.php';

//require_once dirname($_SERVER['DOCUMENT_ROOT']).'/priv/lernkarten/config.php';

// Kategorien laden
$categories = $pdo->query("
    SELECT id, name, parent_id
    FROM categories
    ORDER BY name
")->fetchAll();

// Lernkarten laden
$cards = $pdo->query("
    SELECT
        cards.id,
        cards.front,
        cards.back,
        cards.notes,
        cards.category_id,
        categories.name AS category_name
    FROM cards
    JOIN categories ON categories.id = cards.category_id
    WHERE cards.is_active = 1
    ORDER BY RANDOM()
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lernkarten</title>

    <link href="/lernkarten/css/main.css" type="text/css" rel="stylesheet">

</head>

<body>
    <div class="container">

        <h2>Meine Lernkarten</h2>

        <label for="category">Kategorie auswählen</label>

        <select id="category">
            <option value="all">Alle Kategorien</option>

            <?php foreach ($categories as $category): ?>
                <option value="<?= (int)$category['id'] ?>">
                    <?= htmlspecialchars(
                        $category['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div id="studyArea"></div>

    </div>

    <script>
        const allCards = <?= json_encode(
                                $cards,
                                JSON_HEX_TAG |
                                    JSON_HEX_APOS |
                                    JSON_HEX_QUOT |
                                    JSON_HEX_AMP
                            ) ?>;

        let cards = [];
        let current = 0;
        let flipped = false;

        const categorySelect = document.getElementById('category');
        const studyArea = document.getElementById('studyArea');

        function shuffle(array) {
            const result = [...array];

            for (let i = result.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [result[i], result[j]] = [result[j], result[i]];
            }

            return result;
        }

        function loadCards() {
            const selected = categorySelect.value;

            const filtered = selected === 'all' ?
                allCards :
                allCards.filter(card =>
                    String(card.category_id) === selected
                );

            cards = shuffle(filtered);
            current = 0;
            flipped = false;

            render();
        }

        function render() {
            if (cards.length === 0) {
                studyArea.innerHTML = `
            <div class="empty">
                <h3>Noch keine Lernkarten vorhanden</h3>
                <p>Hier erscheinen deine Karten, sobald wir sie angelegt haben.</p>
            </div>
        `;
                return;
            }

            const card = cards[current];

            const content = flipped ? card.back : card.front;
            const label = flipped ? 'Antwort' : 'Frage';

            studyArea.innerHTML = `
        <div class="counter">
            Karte ${current + 1} von ${cards.length}
        </div>

        <div class="card" id="flashcard" role="button"
             tabindex="0" aria-label="Karte umdrehen">

            <div class="card-label">${label}</div>

            <div class="card-text" id="cardText"></div>

            ${flipped && card.notes ? `
                <div class="notes" id="cardNotes"></div>
            ` : ''}

            <div class="card-hint">
                Klicken zum Umdrehen
            </div>
        </div>

        <div class="controls">
            <button id="previous">Zurück</button>
            <button id="flip" class="primary">Umdrehen</button>
            <button id="next">Weiter</button>
        </div>
    `;

            // Text sicher als Text einsetzen, nicht als HTML
            document.getElementById('cardText').textContent = content;

            if (flipped && card.notes) {
                document.getElementById('cardNotes').textContent =
                    'Zusatzinfo: ' + card.notes;
            }

            document.getElementById('flashcard')
                .addEventListener('click', flipCard);

            document.getElementById('flashcard')
                .addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        flipCard();
                    }
                });

            document.getElementById('flip')
                .addEventListener('click', flipCard);

            document.getElementById('previous')
                .addEventListener('click', previousCard);

            document.getElementById('next')
                .addEventListener('click', nextCard);
        }

        function flipCard() {
            flipped = !flipped;
            render();
        }

        function nextCard() {
            current = (current + 1) % cards.length;
            flipped = false;
            render();
        }

        function previousCard() {
            current = (current - 1 + cards.length) % cards.length;
            flipped = false;
            render();
        }

        categorySelect.addEventListener('change', loadCards);

        loadCards();
    </script>

</body>

</html>