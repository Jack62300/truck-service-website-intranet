<?php
/**
 * Script pour générer un diagramme ER Mermaid à partir des entités Doctrine
 */

require_once __DIR__ . '/vendor/autoload.php';

use Doctrine\ORM\Mapping\ClassMetadata;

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
    $shortName = $meta->getReflectionClass()->getShortName();

    $entities[$shortName] = [];

    // Colonnes (max 6 pour lisibilité)
    $fieldCount = 0;
    foreach ($meta->getFieldNames() as $field) {
        if ($fieldCount >= 6) break;
        $mapping = $meta->getFieldMapping($field);
        $type = $mapping['type'] ?? 'string';
        // Nettoyer le type pour Mermaid
        $type = str_replace(['_immutable', 'datetime', 'date'], ['', 'datetime', 'date'], $type);
        $type = preg_replace('/[^a-zA-Z0-9]/', '', $type);
        if (empty($type)) $type = 'string';

        // Nettoyer le nom du champ
        $cleanField = preg_replace('/[^a-zA-Z0-9_]/', '', $field);
        if (!empty($cleanField)) {
            $entities[$shortName][] = "$type $cleanField";
        }
        $fieldCount++;
    }

    // Relations
    foreach ($meta->getAssociationMappings() as $assocName => $assoc) {
        $targetEntity = $assoc['targetEntity'];
        $targetShort = (new \ReflectionClass($targetEntity))->getShortName();

        // Nettoyer le nom de l'association
        $cleanAssocName = preg_replace('/[^a-zA-Z0-9_]/', '', $assocName);

        if ($assoc['type'] === ClassMetadata::MANY_TO_ONE) {
            $relations[] = "    $shortName }o--|| $targetShort : $cleanAssocName";
        } elseif ($assoc['type'] === ClassMetadata::MANY_TO_MANY) {
            if ($assoc['isOwningSide'] ?? false) {
                $relations[] = "    $shortName }o--o{ $targetShort : $cleanAssocName";
            }
        } elseif ($assoc['type'] === ClassMetadata::ONE_TO_ONE) {
            if ($assoc['isOwningSide'] ?? false) {
                $relations[] = "    $shortName ||--|| $targetShort : $cleanAssocName";
            }
        }
    }
}

// Écrire les entités
foreach ($entities as $name => $fields) {
    $mermaid .= "    $name {\n";
    foreach ($fields as $field) {
        $mermaid .= "        $field\n";
    }
    $mermaid .= "    }\n";
}

// Écrire les relations (dédupliquées)
$uniqueRelations = array_unique($relations);
foreach ($uniqueRelations as $relation) {
    $mermaid .= "$relation\n";
}

$generationDate = date('d/m/Y H:i');
$entityCount = count($entities);

// Créer le fichier HTML
$html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TWV - Schéma Base de Données</title>
    <script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
    <style>
        * { box-sizing: border-box; }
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
            margin-bottom: 10px;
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
            font-size: 14px;
        }
        button:hover {
            background: #e0b000;
        }
        #diagram {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow: auto;
            max-height: 80vh;
        }
        .mermaid {
            text-align: center;
        }
        @media print {
            body { background: white; padding: 0; }
            .controls { display: none; }
            h1 { color: #333; }
            #diagram { max-height: none; overflow: visible; }
        }
    </style>
</head>
<body>
    <h1>TWV - Schéma Base de Données</h1>
    <p class="info">{$entityCount} entités - Généré le {$generationDate}</p>

    <div class="controls">
        <button onclick="downloadSVG()">Télécharger SVG</button>
        <button onclick="window.print()">Imprimer / PDF</button>
    </div>

    <div id="diagram">
        <pre class="mermaid">
{$mermaid}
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
                useMaxWidth: false
            },
            securityLevel: 'loose'
        });

        function downloadSVG() {
            setTimeout(() => {
                const svg = document.querySelector('#diagram svg');
                if (svg) {
                    const svgData = new XMLSerializer().serializeToString(svg);
                    const blob = new Blob([svgData], {type: 'image/svg+xml'});
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'twv_database_schema.svg';
                    a.click();
                    URL.revokeObjectURL(url);
                } else {
                    alert('Le diagramme n\\'est pas encore chargé');
                }
            }, 500);
        }
    </script>
</body>
</html>
HTML;

file_put_contents(__DIR__ . '/public/database_schema.html', $html);

echo "Schéma généré avec $entityCount entités: public/database_schema.html\n";
