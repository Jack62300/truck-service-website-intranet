<?php
// Script temporaire pour générer le schéma - supprimer après utilisation
require_once __DIR__ . '/../vendor/autoload.php';

$kernel = new App\Kernel($_SERVER['APP_ENV'] ?? 'prod', false);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine.orm.entity_manager');
$metadata = $em->getMetadataFactory()->getAllMetadata();

$mermaid = "erDiagram\n";
$relations = [];

foreach ($metadata as $meta) {
    $name = $meta->getReflectionClass()->getShortName();
    $mermaid .= "    $name {\n";
    $i = 0;
    foreach ($meta->getFieldNames() as $field) {
        if ($i++ >= 4) break;
        $type = preg_replace('/[^a-zA-Z]/', '', $meta->getFieldMapping($field)['type'] ?? 'string');
        if (empty($type)) $type = 'string';
        $cleanField = preg_replace('/[^a-zA-Z0-9_]/', '', $field);
        $mermaid .= "        $type $cleanField\n";
    }
    $mermaid .= "    }\n";

    foreach ($meta->getAssociationMappings() as $assocName => $assoc) {
        $target = (new ReflectionClass($assoc['targetEntity']))->getShortName();
        $cleanAssoc = preg_replace('/[^a-zA-Z0-9_]/', '', $assocName);
        if ($assoc['type'] == 2) { // ManyToOne
            $relations[] = "    $name }o--|| $target : $cleanAssoc";
        } elseif ($assoc['type'] == 8 && ($assoc['isOwningSide'] ?? false)) { // ManyToMany
            $relations[] = "    $name }o--o{ $target : $cleanAssoc";
        }
    }
}

foreach (array_unique($relations) as $r) {
    $mermaid .= "$r\n";
}

$count = count($metadata);
$date = date('d/m/Y H:i');

// Sauvegarder le fichier HTML
$html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TWV - Schéma Base de Données</title>
    <script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #1a1a2e; color: white; }
        h1 { text-align: center; color: #f2c300; }
        .info { text-align: center; color: #888; margin-bottom: 20px; }
        .controls { text-align: center; margin-bottom: 20px; }
        button { background: #f2c300; color: #1a1a2e; border: none; padding: 10px 20px; margin: 5px; cursor: pointer; border-radius: 5px; font-weight: bold; }
        button:hover { background: #e0b000; }
        #diagram { background: white; padding: 20px; border-radius: 10px; overflow: auto; }
        @media print { body { background: white; } .controls { display: none; } h1 { color: #333; } }
    </style>
</head>
<body>
    <h1>TWV - Schéma Base de Données</h1>
    <p class="info">$count entités - Généré le $date</p>
    <div class="controls">
        <button onclick="downloadSVG()">Télécharger SVG</button>
        <button onclick="window.print()">Imprimer / PDF</button>
    </div>
    <div id="diagram">
        <pre class="mermaid">
$mermaid
        </pre>
    </div>
    <script>
        mermaid.initialize({startOnLoad: true, theme: 'default', securityLevel: 'loose'});
        function downloadSVG() {
            setTimeout(() => {
                const svg = document.querySelector('#diagram svg');
                if (svg) {
                    const blob = new Blob([new XMLSerializer().serializeToString(svg)], {type: 'image/svg+xml'});
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = 'twv_database_schema.svg';
                    a.click();
                }
            }, 500);
        }
    </script>
</body>
</html>
HTML;

file_put_contents(__DIR__ . '/database_schema.html', $html);

// Rediriger vers le fichier généré
header('Location: /database_schema.html');
exit;
