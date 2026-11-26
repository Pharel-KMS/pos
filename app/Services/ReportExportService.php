<?php
namespace SmartPOS\Services;

final class ReportExportService
{
    private function safeName(string $name): string { return preg_replace('/[^A-Za-z0-9._-]+/','-',strtolower(trim($name))) ?: 'report'; }
    public function excel(string $title,array $rows,array $meta=[]): never
    {
        $title=\smartpos_translate_phrase($title); $meta=$this->translatedMeta($meta);
        $filename=$this->safeName($title).'-'.date('Ymd-His').'.xls';
        header('Content-Type: application/vnd.ms-excel; charset=utf-8'); header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
<Styles><Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#E7F2F0" ss:Pattern="Solid"/></Style><Style ss:ID="Title"><Font ss:Bold="1" ss:Size="16"/></Style></Styles><Worksheet ss:Name="Report"><Table>
<Row><Cell ss:StyleID="Title"><Data ss:Type="String"><?=htmlspecialchars(setting('business_name','Smart POS').' - '.$title,ENT_XML1)?></Data></Cell></Row>
<?php foreach($meta as $k=>$v):?><Row><Cell><Data ss:Type="String"><?=htmlspecialchars((string)$k,ENT_XML1)?></Data></Cell><Cell><Data ss:Type="String"><?=htmlspecialchars((string)$v,ENT_XML1)?></Data></Cell></Row><?php endforeach;?>
<?php if($rows):?><Row><?php foreach(array_keys($rows[0]) as $h):?><Cell ss:StyleID="Header"><Data ss:Type="String"><?=htmlspecialchars(\smartpos_translate_phrase((string)$h),ENT_XML1)?></Data></Cell><?php endforeach;?></Row><?php foreach($rows as $row):?><Row><?php foreach($row as $v): $isNum=is_numeric($v)&&$v!=='';?><Cell><Data ss:Type="<?=$isNum?'Number':'String'?>"><?=htmlspecialchars((string)$v,ENT_XML1)?></Data></Cell><?php endforeach;?></Row><?php endforeach;?><?php else:?><Row><Cell><Data ss:Type="String"><?=htmlspecialchars(\smartpos_translate_phrase('No data'),ENT_XML1)?></Data></Cell></Row><?php endif;?>
</Table></Worksheet></Workbook><?php exit;
    }
    public function csv(string $title,array $rows): never
    {
        $title=\smartpos_translate_phrase($title);
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="'.$this->safeName($title).'-'.date('Ymd-His').'.csv"'); $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); if($rows){fputcsv($out,array_map(fn($h)=>\smartpos_translate_phrase((string)$h),array_keys($rows[0])));foreach($rows as $r)fputcsv($out,$r);}else fputcsv($out,[\smartpos_translate_phrase('No data')]);fclose($out);exit;
    }
    public function pdf(string $title,array $rows,array $meta=[]): never
    {
        $title=\smartpos_translate_phrase($title); $meta=$this->translatedMeta($meta);
        $lines=[]; $business=(string)setting('business_name','Smart POS'); $lines[]=$business; $lines[]='Smart POS - '.$title; $lines[]=str_repeat('-',90);
        foreach($meta as $k=>$v)$lines[]=$k.': '.$v; if($meta)$lines[]=str_repeat('-',90);
        if($rows){$headers=array_map(fn($h)=>\smartpos_translate_phrase((string)$h),array_keys($rows[0]));$lines[]=implode(' | ',$headers);$lines[]=str_repeat('-',90);foreach($rows as $row){$parts=[];foreach($row as $v){$s=preg_replace('/\s+/',' ',strip_tags((string)$v));$parts[]=mb_strimwidth($s,0,28,'...');}$line=implode(' | ',$parts);while(mb_strlen($line)>110){$lines[]=mb_substr($line,0,110);$line=mb_substr($line,110);} $lines[]=$line;}} else $lines[]=\smartpos_translate_phrase('No data.');
        $pages=array_chunk($lines,46); $objects=[]; $fontId=3; $pageIds=[]; $contentIds=[]; $next=4;
        foreach($pages as $_){$pageIds[]=$next++;$contentIds[]=$next++;}
        $kids=implode(' ',array_map(fn($id)=>$id.' 0 R',$pageIds));
        $objects[1]="<< /Type /Catalog /Pages 2 0 R >>"; $objects[2]="<< /Type /Pages /Kids [{$kids}] /Count ".count($pages)." >>"; $objects[3]="<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        foreach($pages as $i=>$plines){$content="BT\n/F1 9 Tf\n36 806 Td\n";foreach($plines as $j=>$line){$text=$this->pdfText($line);if($j>0)$content.="0 -16 Td\n";$content.="({$text}) Tj\n";}$content.="ET";$cid=$contentIds[$i];$pid=$pageIds[$i];$objects[$cid]="<< /Length ".strlen($content)." >>\nstream\n{$content}\nendstream";$objects[$pid]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 {$fontId} 0 R >> >> /Contents {$cid} 0 R >>";}
        ksort($objects);$pdf="%PDF-1.4\n";$offsets=[0=>0];foreach($objects as $id=>$obj){$offsets[$id]=strlen($pdf);$pdf.="{$id} 0 obj\n{$obj}\nendobj\n";}$xref=strlen($pdf);$max=max(array_keys($objects));$pdf.="xref\n0 ".($max+1)."\n0000000000 65535 f \n";for($id=1;$id<=$max;$id++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$id]??0);$pdf.="trailer\n<< /Size ".($max+1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="'.$this->safeName($title).'-'.date('Ymd-His').'.pdf"'); header('Content-Length: '.strlen($pdf)); echo $pdf; exit;
    }
    private function translatedMeta(array $meta): array
    {
        $out=[]; foreach($meta as $k=>$v)$out[\smartpos_translate_phrase((string)$k)]=$v; return $out;
    }
    private function pdfText(string $s): string
    {
        $x=@iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$s); if($x===false)$x=$s; return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$x);
    }
}
