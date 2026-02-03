<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    /**
     * Export data to CSV format
     *
     * @param array $headers Column headers
     * @param array $rows Data rows (each row is an array of values)
     * @param string $filename Output filename
     */
    public function exportToCsv(array $headers, array $rows, string $filename): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            // Headers
            fputcsv($handle, $headers, ';');

            // Data rows
            foreach ($rows as $row) {
                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', sprintf('attachment; filename="%s"', $filename));

        return $response;
    }

    /**
     * Export data to HTML table format (for Excel import)
     *
     * @param array $headers Column headers
     * @param array $rows Data rows
     * @param string $filename Output filename
     * @param string $title Optional title for the document
     */
    public function exportToExcel(array $headers, array $rows, string $filename, string $title = ''): Response
    {
        $html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #333; padding: 8px; text-align: left; }
    th { background: #f2c300; color: #000; font-weight: bold; }
    tr:nth-child(even) { background: #f9f9f9; }
    h1 { color: #333; }
</style>
</head>
<body>';

        if ($title) {
            $html .= '<h1>' . htmlspecialchars($title) . '</h1>';
        }

        $html .= '<table><thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>' . htmlspecialchars($header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . htmlspecialchars((string) $cell) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        $response = new Response($html);
        $response->headers->set('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $response->headers->set('Content-Disposition', sprintf('attachment; filename="%s"', $filename));

        return $response;
    }
}
