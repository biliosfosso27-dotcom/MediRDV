<?php
declare(strict_types=1);

/**
 * Wrapper FPDF — génération de PDFs (rapports, récapitulatifs RDV).
 */
class PdfService
{
    public function generateRapport(array $data, int $mois, int $annee): void
    {
        require_once ROOT . '/vendor/setasign/fpdf/fpdf.php';

        $nomMois = ['', 'Janvier','Février','Mars','Avril','Mai','Juin',
                        'Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

        $pdf = new FPDF();
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->SetTextColor(46, 92, 75);
        $pdf->Cell(0, 12, 'MediRDV - Rapport mensuel', 0, 1, 'C');
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->SetTextColor(108, 120, 114);
        $pdf->Cell(0, 8, $nomMois[$mois] . ' ' . $annee, 0, 1, 'C');
        $pdf->Ln(6);

        // Tableau
        $pdf->SetFillColor(225, 245, 238);
        $pdf->SetTextColor(0);
        $pdf->SetFont('Helvetica', 'B', 10);
        $cols = ['Médecin', 'Spécialité', 'Consultations', 'Annulations', 'Absences'];
        $widths = [55, 45, 30, 30, 30];
        foreach ($cols as $i => $col) {
            $pdf->Cell($widths[$i], 9, $col, 1, 0, 'C', true);
        }
        $pdf->Ln();

        $pdf->SetFont('Helvetica', '', 9);
        foreach ($data as $i => $row) {
            $fill = $i % 2 === 0;
            if ($fill) $pdf->SetFillColor(245, 247, 246);
            $pdf->Cell(55, 8, mb_convert_encoding($row['prenom'] . ' ' . $row['nom'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fill);
            $pdf->Cell(45, 8, mb_convert_encoding($row['specialite'], 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', $fill);
            $pdf->Cell(30, 8, $row['nb_consulte'], 1, 0, 'C', $fill);
            $pdf->Cell(30, 8, $row['nb_annule'],   1, 0, 'C', $fill);
            $pdf->Cell(30, 8, $row['nb_absent'],   1, 0, 'C', $fill);
            $pdf->Ln();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="rapport_' . $annee . '_' . str_pad((string)$mois, 2, '0', STR_PAD_LEFT) . '.pdf"');
        $pdf->Output('S');
    }

    public function generateRdvRecap(array $rdv): void
    {
        require_once ROOT . '/vendor/setasign/fpdf/fpdf.php';

        $pdf = new FPDF();
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->SetTextColor(46, 92, 75);
        $pdf->Cell(0, 12, 'Recapitulatif de rendez-vous', 0, 1, 'C');
        $pdf->Ln(4);

        $pdf->SetFont('Helvetica', '', 11);
        $pdf->SetTextColor(0);
        $date = (new DateTime($rdv['date_heure']))->format('d/m/Y à H\hi');
        $lines = [
            'Patient'   => $rdv['patient_prenom'] . ' ' . $rdv['patient_nom'],
            'Médecin'   => 'Dr. ' . $rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom'],
            'Specialite'=> $rdv['specialite_nom'],
            'Date'      => $date,
            'Statut'    => ucfirst($rdv['statut']),
        ];
        foreach ($lines as $label => $val) {
            $pdf->SetFont('Helvetica', 'B', 10); $pdf->Cell(45, 8, $label . ' :');
            $pdf->SetFont('Helvetica', '', 10);  $pdf->Cell(0, 8, mb_convert_encoding($val, 'ISO-8859-1', 'UTF-8'), 0, 1);
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="rdv_' . $rdv['id'] . '.pdf"');
        $pdf->Output('S');
    }
}
