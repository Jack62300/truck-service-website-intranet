<?php

namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:generate-schema',
    description: 'Génère un diagramme ER de la base de données en HTML/Mermaid'
)]
class GenerateSchemaCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%kernel.project_dir%')]
        private string $projectDir
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();

        $mermaid = "erDiagram\n";
        $entities = [];
        $relations = [];

        foreach ($metadata as $meta) {
            /** @var ClassMetadata $meta */
            $shortName = $meta->getReflectionClass()->getShortName();
            $entities[$shortName] = [];

            // Colonnes (max 5 pour lisibilité)
            $fieldCount = 0;
            foreach ($meta->getFieldNames() as $field) {
                if ($fieldCount >= 5) break;
                $mapping = $meta->getFieldMapping($field);
                $type = $mapping['type'] ?? 'string';
                $type = preg_replace('/[^a-zA-Z]/', '', $type);
                if (empty($type)) $type = 'string';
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
                $cleanAssocName = preg_replace('/[^a-zA-Z0-9_]/', '', $assocName);

                if ($assoc['type'] === ClassMetadata::MANY_TO_ONE) {
                    $relations[] = "    $shortName }o--|| $targetShort : $cleanAssocName";
                } elseif ($assoc['type'] === ClassMetadata::MANY_TO_MANY && ($assoc['isOwningSide'] ?? false)) {
                    $relations[] = "    $shortName }o--o{ $targetShort : $cleanAssocName";
                } elseif ($assoc['type'] === ClassMetadata::ONE_TO_ONE && ($assoc['isOwningSide'] ?? false)) {
                    $relations[] = "    $shortName ||--|| $targetShort : $cleanAssocName";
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

        // Écrire les relations
        foreach (array_unique($relations) as $relation) {
            $mermaid .= "$relation\n";
        }

        $generationDate = date('d/m/Y H:i');
        $entityCount = count($entities);

        $html = $this->getHtmlTemplate($mermaid, $entityCount, $generationDate);

        $outputPath = $this->projectDir . '/public/database_schema.html';
        file_put_contents($outputPath, $html);

        $io->success("Schéma généré avec $entityCount entités: $outputPath");

        return Command::SUCCESS;
    }

    private function getHtmlTemplate(string $mermaid, int $entityCount, string $date): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TWV - Schéma Base de Données</title>
    <script src="https://cdn.jsdelivr.net/npm/mermaid@10/dist/mermaid.min.js"></script>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #1a1a2e; color: white; }
        h1 { text-align: center; color: #f2c300; margin-bottom: 10px; }
        .info { text-align: center; margin-bottom: 20px; color: #888; }
        .controls { text-align: center; margin-bottom: 20px; }
        button { background: #f2c300; color: #1a1a2e; border: none; padding: 10px 20px; margin: 5px; cursor: pointer; border-radius: 5px; font-weight: bold; }
        button:hover { background: #e0b000; }
        #diagram { background: white; padding: 20px; border-radius: 10px; overflow: auto; }
        @media print { body { background: white; } .controls { display: none; } h1 { color: #333; } }
    </style>
</head>
<body>
    <h1>TWV - Schéma Base de Données</h1>
    <p class="info">{$entityCount} entités - Généré le {$date}</p>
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
        mermaid.initialize({ startOnLoad: true, theme: 'default', securityLevel: 'loose' });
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
    }
}
