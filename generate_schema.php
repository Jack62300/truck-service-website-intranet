<?php
/**
 * Script pour générer un diagramme ER Mermaid à partir des entités Doctrine
 */

require_once __DIR__ . '/vendor/autoload.php';

use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\Component\Dotenv\Dotenv;

// Charger l'environnement
$dotenv = new Dotenv();
$dotenv->loadEnv(__DIR__ . '/.env');

// Boot kernel
$kernel = new \App\Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool)($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();

$container = $kernel->getContainer();
$em = $container->get('doctrine.orm.entity_manager');

$metadata = $em->getMetadataFactory()->getAllMetadata();

// Générer le diagramme Mermaid
$mermaid = "erDiagram\n";

$entities = [];
$relations = [];

foreach ($metadata as $meta) {
    /** @var ClassMetadata $meta */
    $tableName = $meta->getTableName();
    $shortName = $meta->getReflectionClass()->getShortName();

    $entities[$shortName] = [];

    // Colonnes
    foreach ($meta->getFieldNames() as $field) {
        $mapping = $meta->getFieldMapping($field);
        $type = $mapping['type'] ?? 'string';
        $nullable = ($mapping['nullable'] ?? false) ? '?' : '';
        $entities[$shortName][] = "$type $nullable$field";
    }

    // Relations
    foreach ($meta->getAssociationMappings() as $assocName => $assoc) {
        $targetEntity = $assoc['targetEntity'];
        $targetShort = (new \ReflectionClass($targetEntity))->getShortName();

        if ($assoc['type'] === ClassMetadata::MANY_TO_ONE) {
            $relations[] = "$shortName }o--|| $targetShort : \"$assocName\"";
        } elseif ($assoc['type'] === ClassMetadata::ONE_TO_MANY) {
            // Skip inverse side
        } elseif ($assoc['type'] === ClassMetadata::MANY_TO_MANY) {
            if ($assoc['isOwningSide'] ?? false) {
                $relations[] = "$shortName }o--o{ $targetShort : \"$assocName\"";
            }
        } elseif ($assoc['type'] === ClassMetadata::ONE_TO_ONE) {
            if ($assoc['isOwningSide'] ?? false) {
                $relations[] = "$shortName ||--|| $targetShort : \"$assocName\"";
            }
        }
    }
}

// Écrire les entités
foreach ($entities as $name => $fields) {
    $mermaid .= "    $name {\n";
    foreach (array_slice($fields, 0, 8) as $field) { // Limiter à 8 champs pour lisibilité
        $mermaid .= "        $field\n";
    }
    if (count($fields) > 8) {
        $mermaid .= "        string ...\n";
    }
    $mermaid .= "    }\n";
}

// Écrire les relations
foreach ($relations as $relation) {
    $mermaid .= "    $relation\n";
}

// Créer le fichier HTML
$html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TWV - Schéma Base de Données</title>
    <script src="https://cdn.jsdelivr.net/npm/mermaid/dist/mermaid.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #1a1a2e;
            color: white;
        }
        h1 {
            text-align: center;
            color: #f2c300;
        }
        .info {
            text-align: center;
            margin-bottom: 20px;
            color: #888;
        }
        .controls {
            text-align: center;
            margin-bottom: 20px;
        }
        button {
            background: #f2c300;
            color: #1a1a2e;
            border: none;
            padding: 10px 20px;
            margin: 5px;
            cursor: pointer;
            border-radius: 5px;
            font-weight: bold;
        }
        button:hover {
            background: #e0b000;
        }
        #diagram {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow: auto;
            max-width: 100%;
        }
        .mermaid {
            text-align: center;
        }
    </style>
</head>
<body>
    <h1>TWV - Schéma Base de Données</h1>
    <p class="info">82 entités - Généré le {$date}</p>

    <div class="controls">
        <button onclick="downloadSVG()">Télécharger SVG</button>
        <button onclick="downloadPNG()">Télécharger PNG</button>
        <button onclick="window.print()">Imprimer / PDF</button>
    </div>

    <div id="diagram">
        <pre class="mermaid">
$mermaid
        </pre>
    </div>

    <script>
        mermaid.initialize({
            startOnLoad: true,
            theme: 'default',
            er: {
                diagramPadding: 20,
                layoutDirection: 'TB',
                minEntityWidth: 100,
                minEntityHeight: 75,
                entityPadding: 15,
                useMaxWidth: true
            }
        });

        function downloadSVG() {
            const svg = document.querySelector('#diagram svg');
            if (svg) {
                const svgData = new XMLSerializer().serializeToString(svg);
                const blob = new Blob([svgData], {type: 'image/svg+xml'});
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'twv_database_schema.svg';
                a.click();
            }
        }

        function downloadPNG() {
            const svg = document.querySelector('#diagram svg');
            if (svg) {
                const svgData = new XMLSerializer().serializeToString(svg);
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                const img = new Image();

                img.onload = function() {
                    canvas.width = img.width * 2;
                    canvas.height = img.height * 2;
                    ctx.fillStyle = 'white';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                    const a = document.createElement('a');
                    a.href = canvas.toDataURL('image/png');
                    a.download = 'twv_database_schema.png';
                    a.click();
                };

                img.src = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgData)));
            }
        }
    </script>
</body>
</html>
HTML;

$generationDate = date('d/m/Y H:i');
$html = str_replace('{$date}', $generationDate, $html);

file_put_contents(__DIR__ . '/public/database_schema.html', $html);

echo "Schéma généré: public/database_schema.html\n";
echo "Ouvrez ce fichier dans votre navigateur pour visualiser et exporter.\n";
