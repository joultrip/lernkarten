
<?php

require_once __DIR__ . '/auth.php';
require_once dirname($_SERVER['DOCUMENT_ROOT'])
    . '/priv/lernkarten/config.php';

/*
|--------------------------------------------------------------------------
| Hilfsfunktionen
|--------------------------------------------------------------------------
*/

// Kategorie anhand von Name und Elternkategorie finden.
// Existiert sie noch nicht, wird sie angelegt.
function getCategory(PDO $pdo, string $name, ?int $parentId = null): int
{
    $stmt = $pdo->prepare("
        SELECT id
        FROM categories
        WHERE name = ?
          AND parent_id IS ?
        LIMIT 1
    ");
    $stmt->execute([$name, $parentId]);

    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int)$id;
    }

    $stmt = $pdo->prepare("
        INSERT INTO categories (name, parent_id, sort_order)
        VALUES (?, ?, 0)
    ");
    $stmt->execute([$name, $parentId]);

    return (int)$pdo->lastInsertId();
}


// Tag finden oder anlegen.
function getTag(PDO $pdo, string $name, string $description): int
{
    $stmt = $pdo->prepare("
        SELECT id FROM tags WHERE name = ?
    ");
    $stmt->execute([$name]);

    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int)$id;
    }

    $stmt = $pdo->prepare("
        INSERT INTO tags (name, description)
        VALUES (?, ?)
    ");
    $stmt->execute([$name, $description]);

    return (int)$pdo->lastInsertId();
}


// Karte finden oder anlegen.
// Bestehende Karten werden ausdrücklich NICHT überschrieben.
function getCard(
    PDO $pdo,
    int $categoryId,
    string $front,
    string $back,
    string $notes = ''
): int {
    $stmt = $pdo->prepare("
        SELECT id
        FROM cards
        WHERE category_id = ?
          AND front = ?
        LIMIT 1
    ");
    $stmt->execute([$categoryId, $front]);

    $id = $stmt->fetchColumn();

    if ($id !== false) {
        return (int)$id;
    }

    $stmt = $pdo->prepare("
        INSERT INTO cards
            (category_id, front, back, notes, is_active,
             sort_order, created_at, updated_at)
        VALUES
            (?, ?, ?, ?, 1, 0, datetime('now'), datetime('now'))
    ");

    $stmt->execute([
        $categoryId,
        $front,
        $back,
        $notes
    ]);

    return (int)$pdo->lastInsertId();
}


// Karte und Tag miteinander verbinden.
function connectTag(PDO $pdo, int $cardId, int $tagId): void
{
    $stmt = $pdo->prepare("
        INSERT OR IGNORE INTO card_tags (card_id, tag_id)
        VALUES (?, ?)
    ");
    $stmt->execute([$cardId, $tagId]);
}


/*
|--------------------------------------------------------------------------
| Datenbank vorbereiten und Beispieldaten anlegen
|--------------------------------------------------------------------------
*/

try {
    $pdo->beginTransaction();

    // 1. Vorlagenfeld in categories ergänzen
    $columns = $pdo->query("
        PRAGMA table_info(categories)
    ")->fetchAll();

    $hasTemplate = false;

    foreach ($columns as $column) {
        if ($column['name'] === 'template') {
            $hasTemplate = true;
            break;
        }
    }

    if (!$hasTemplate) {
        $pdo->exec("
            ALTER TABLE categories
            ADD COLUMN template TEXT
        ");
    }


    // 2. Tag-Tabellen anlegen
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tags (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            description TEXT DEFAULT ''
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS card_tags (
            card_id INTEGER NOT NULL,
            tag_id INTEGER NOT NULL,
            PRIMARY KEY (card_id, tag_id),
            FOREIGN KEY (card_id)
                REFERENCES cards(id) ON DELETE CASCADE,
            FOREIGN KEY (tag_id)
                REFERENCES tags(id) ON DELETE CASCADE
        )
    ");


    /*
    |--------------------------------------------------------------------------
    | 3. Kategorien
    |--------------------------------------------------------------------------
    */

    $meds = getCategory($pdo, 'Meds');

    $anatomie = getCategory($pdo, 'Anatomie');

    $analgetika = getCategory($pdo, 'Analgetika', $meds);

    $nichtopioide = getCategory($pdo, 'Nichtopioide', $analgetika);

    $anilide = getCategory($pdo, 'Anilide', $nichtopioide);

    $nsar = getCategory($pdo, 'NSAR', $nichtopioide);

    $pyrazolone = getCategory($pdo, 'Pyrazolone', $nichtopioide);

    $opioide = getCategory($pdo, 'Opioide', $analgetika);

    $schwachOpioide = getCategory(
        $pdo,
        'Schwach wirksame Opioide',
        $opioide
    );

    $starkOpioide = getCategory(
        $pdo,
        'Stark wirksame Opioide',
        $opioide
    );


    /*
    |--------------------------------------------------------------------------
    | 4. Medikamentenvorlage
    |--------------------------------------------------------------------------
    |
    | Die Vorlage wird nur eingetragen, wenn noch keine vorhanden ist.
    | Die ##-Markierungen bleiben in der Datenbank erhalten.
    |
    */

    $template = "## Wirkmechanismus

## Indikationen

## Nebenwirkungen

## Kontraindikationen

## Pflegehinweise

## Cave";

    $stmt = $pdo->prepare("
        UPDATE categories
        SET template = ?
        WHERE id = ?
          AND (template IS NULL OR TRIM(template) = '')
    ");
    $stmt->execute([$template, $meds]);


    /*
    |--------------------------------------------------------------------------
    | 5. Tags
    |--------------------------------------------------------------------------
    */

    $tagDefinitions = [
        'Atemdepression' =>
        'Verminderter Atemantrieb mit möglicher Hypoventilation.',

        'Obstipation' =>
        'Verstopfung bzw. erschwerte Darmentleerung.',

        'Sedierung' =>
        'Dämpfung des zentralen Nervensystems mit Müdigkeit und Benommenheit.',

        'Übelkeit/Erbrechen' =>
        'Mögliche gastrointestinale Nebenwirkung.',

        'GI-Blutungsrisiko' =>
        'Erhöhtes Risiko für Blutungen im Magen-Darm-Trakt.',

        'Nephrotoxizität' =>
        'Mögliche Schädigung der Nierenfunktion.',

        'Hepatotoxizität' =>
        'Mögliche Schädigung der Leber.',

        'Agranulozytose' =>
        'Starker Rückgang bestimmter weißer Blutkörperchen.',

        'Entzug/Ausschleichen' =>
        'Risiko von Entzugssymptomen bei abruptem Absetzen.',

        'Antidot' =>
        'Gegenmittel bei Überdosierung oder Vergiftung.'
    ];

    $tags = [];

    foreach ($tagDefinitions as $name => $description) {
        $tags[$name] = getTag($pdo, $name, $description);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. Beispielkarten
    |--------------------------------------------------------------------------
    |
    | Front = Wirkstoffname
    | Back  = Inhalt mit ##-Überschriften
    |
    */

    $cards = [];

    // PARACETAMOL
    $cards[] = [
        'category' => $anilide,
        'front' => 'Paracetamol',
        'back' => "## Wirkmechanismus

Zentral vorwiegend schmerzstillend und fiebersenkend. Die periphere antientzündliche Wirkung ist gering.

## Indikationen

Leichte bis mäßig starke Schmerzen und Fieber.

## Nebenwirkungen

Bei bestimmungsgemäßer Anwendung meist gut verträglich. Bei Überdosierung Gefahr schwerer Leberschäden.

## Kontraindikationen

Schwere Leberfunktionsstörungen.

## Pflegehinweise

Auf Tagesgesamtdosis und mögliche Kombinationen mit anderen paracetamolhaltigen Präparaten achten.

## Cave

Überdosierung kann zu schwerer Hepatotoxizität führen.",
        'tags' => ['Hepatotoxizität']
    ];

    // IBUPROFEN
    $cards[] = [
        'category' => $nsar,
        'front' => 'Ibuprofen',
        'back' => "## Wirkmechanismus

Hemmung der Cyclooxygenasen COX-1 und COX-2. Dadurch sinkt die Prostaglandinsynthese.

## Indikationen

Schmerzen, Fieber und entzündliche Beschwerden.

## Nebenwirkungen

Magen-Darm-Beschwerden, Ulzera, Blutungen, Einschränkung der Nierenfunktion und Flüssigkeitsretention.

## Kontraindikationen

Unter anderem aktive Magen-Darm-Ulzera, schwere Nieren- oder Herzinsuffizienz sowie bestimmte Situationen im letzten Schwangerschaftsdrittel.

## Pflegehinweise

Auf Magen-Darm-Beschwerden, Blutungszeichen, Blutdruck, Ödeme und Nierenfunktion achten.

## Cave

Erhöhtes GI-Blutungsrisiko und mögliche Verschlechterung der Nierenfunktion.",
        'tags' => [
            'GI-Blutungsrisiko',
            'Nephrotoxizität'
        ]
    ];

    // DICLOFENAC
    $cards[] = [
        'category' => $nsar,
        'front' => 'Diclofenac',
        'back' => "## Wirkmechanismus

Hemmung der Cyclooxygenasen und dadurch verminderte Prostaglandinsynthese.

## Indikationen

Schmerzen und entzündliche Erkrankungen des Bewegungsapparates.

## Nebenwirkungen

Magen-Darm-Beschwerden, Ulzera, Blutungen, Nierenfunktionsstörungen und mögliche kardiovaskuläre Risiken.

## Kontraindikationen

Unter anderem aktive Magen-Darm-Ulzera, schwere Herz-, Nieren- oder Leberinsuffizienz und bestimmte kardiovaskuläre Erkrankungen.

## Pflegehinweise

Auf Blutdruck, Ödeme, Magen-Darm-Beschwerden und Nierenfunktion achten.

## Cave

Kardiovaskuläres Risiko beachten. Nicht unkritisch mit anderen NSAR kombinieren.",
        'tags' => [
            'GI-Blutungsrisiko',
            'Nephrotoxizität'
        ]
    ];

    // METAMIZOL
    $cards[] = [
        'category' => $pyrazolone,
        'front' => 'Metamizol',
        'back' => "## Wirkmechanismus

Schmerzstillend und fiebersenkend. Der genaue Wirkmechanismus ist nicht vollständig geklärt.

## Indikationen

Starke Schmerzen und hohes Fieber, wenn andere Maßnahmen nicht ausreichend wirken oder nicht geeignet sind.

## Nebenwirkungen

Unter anderem Blutdruckabfall, allergische Reaktionen und selten Agranulozytose.

## Kontraindikationen

Unter anderem bekannte Pyrazolon-Unverträglichkeit und bestimmte Störungen der Blutbildung.

## Pflegehinweise

Auf Infektionszeichen wie Fieber, Halsschmerzen oder Schleimhautveränderungen achten.

## Cave

Bei Verdacht auf Agranulozytose sofort ärztlich abklären lassen und das Medikament nicht weiter anwenden.",
        'tags' => [
            'Agranulozytose'
        ]
    ];

    // TRAMADOL
    $cards[] = [
        'category' => $schwachOpioide,
        'front' => 'Tramadol',
        'back' => "## Wirkmechanismus

Schwacher μ-Opioid-Rezeptor-Agonist. Zusätzlich Hemmung der Wiederaufnahme von Noradrenalin und Serotonin.

## Indikationen

Mäßig starke bis starke Schmerzen.

## Nebenwirkungen

Übelkeit, Schwindel, Sedierung, Obstipation und Atemdepression. Außerdem Risiko für Krampfanfälle und Serotonin-Syndrom.

## Kontraindikationen

Unter anderem akute Intoxikation mit Alkohol oder zentral dämpfenden Substanzen sowie bestimmte Epilepsie- und Arzneimittelkonstellationen.

## Pflegehinweise

Bewusstsein, Atmung, Schwindel, Sturzrisiko und Darmtätigkeit beobachten.

## Cave

Abhängigkeit und Entzug sind möglich. Wechselwirkungen mit serotonergen Arzneimitteln beachten.",
        'tags' => [
            'Atemdepression',
            'Obstipation',
            'Sedierung',
            'Übelkeit/Erbrechen',
            'Entzug/Ausschleichen'
        ]
    ];

    // MORPHIN
    $cards[] = [
        'category' => $starkOpioide,
        'front' => 'Morphin',
        'back' => "## Wirkmechanismus

Starker Agonist an μ-Opioid-Rezeptoren. Hemmt die Weiterleitung und Verarbeitung von Schmerzsignalen.

## Indikationen

Starke Schmerzen, beispielsweise bei Tumorerkrankungen oder nach Operationen.

## Nebenwirkungen

Atemdepression, Sedierung, Übelkeit, Erbrechen, Obstipation und Harnverhalt.

## Kontraindikationen

Unter anderem schwere Atemdepression und akutes schweres Asthma ohne Überwachungsmöglichkeit.

## Pflegehinweise

Bewusstsein, Atemfrequenz, Atemtiefe, Sauerstoffsättigung und Schmerzintensität beobachten. Obstipationsprophylaxe berücksichtigen.

## Cave

Atemdepression ist eine besonders wichtige und potenziell lebensbedrohliche Nebenwirkung. Naloxon ist ein Antidot.",
        'tags' => [
            'Atemdepression',
            'Obstipation',
            'Sedierung',
            'Übelkeit/Erbrechen',
            'Antidot',
            'Entzug/Ausschleichen'
        ]
    ];

    // OXYCODON
    $cards[] = [
        'category' => $starkOpioide,
        'front' => 'Oxycodon',
        'back' => "## Wirkmechanismus

Starker Opioid-Rezeptor-Agonist, vor allem an μ-Rezeptoren.

## Indikationen

Starke Schmerzen.

## Nebenwirkungen

Atemdepression, Sedierung, Obstipation, Übelkeit und Erbrechen.

## Kontraindikationen

Unter anderem schwere Atemdepression und akute schwere Atemwegserkrankungen.

## Pflegehinweise

Bewusstsein, Atmung, Schmerzintensität und Darmtätigkeit beobachten. Auf Sturzrisiko achten.

## Cave

Risiko für Abhängigkeit und Atemdepression. Naloxon kann bei Opioidüberdosierung eingesetzt werden.",
        'tags' => [
            'Atemdepression',
            'Obstipation',
            'Sedierung',
            'Übelkeit/Erbrechen',
            'Antidot',
            'Entzug/Ausschleichen'
        ]
    ];


    /*
    |--------------------------------------------------------------------------
    | 7. Karten anlegen und Tags zuordnen
    |--------------------------------------------------------------------------
    */

    foreach ($cards as $cardData) {

        $cardId = getCard(
            $pdo,
            $cardData['category'],
            $cardData['front'],
            $cardData['back']
        );

        foreach ($cardData['tags'] as $tagName) {
            connectTag(
                $pdo,
                $cardId,
                $tags[$tagName]
            );
        }
    }


    // Alles erfolgreich: Änderungen speichern.
    $pdo->commit();


    /*
    |--------------------------------------------------------------------------
    | 8. Ergebnis anzeigen
    |--------------------------------------------------------------------------
    */

    $categoryCount = (int)$pdo->query("
        SELECT COUNT(*) FROM categories
    ")->fetchColumn();

    $tagCount = (int)$pdo->query("
        SELECT COUNT(*) FROM tags
    ")->fetchColumn();

    $cardCount = (int)$pdo->query("
        SELECT COUNT(*) FROM cards
    ")->fetchColumn();

    echo '<h2>Setup erfolgreich abgeschlossen!</h2>';

    echo '<ul>';
    echo '<li>Kategorien: ' . $categoryCount . '</li>';
    echo '<li>Tags: ' . $tagCount . '</li>';
    echo '<li>Karten insgesamt: ' . $cardCount . '</li>';
    echo '</ul>';

    echo '<p>Die Datenbank wurde erweitert und die Beispieldaten wurden angelegt.</p>';

    echo '<p><strong>Wichtig:</strong> Bitte diese Setup-Datei nach erfolgreicher Ausführung wieder löschen.</p>';
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Lernkarten-Setup: ' . $e->getMessage());

    http_response_code(500);

    echo '<h2>Fehler beim Setup</h2>';
    echo '<p>Das Setup konnte nicht abgeschlossen werden.</p>';
    echo '<p>Bitte das PHP-Error-Log prüfen.</p>';
}
