<?php
/** Small dependency-free text PDF writer. WinAnsi body text; UTF-8 UI remains unchanged. */
function ql_pdf(array $lines): string {
    $pages=array_chunk($lines,44);$objects=[];$objects[1]='<< /Type /Catalog /Pages 2 0 R >>';$kids=[];
    $objects[3]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    foreach($pages as $i=>$page){$pid=4+$i*2;$cid=$pid+1;$kids[]=$pid.' 0 R';$stream="BT /F1 11 Tf 48 790 Td 16 TL\n";
        foreach($page as $line){$text=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',(string)$line);$text=str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$text);$stream.='('.$text.") Tj T*\n";}$stream.='ET';
        $objects[$pid]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$cid.' 0 R >>';
        $objects[$cid]='<< /Length '.strlen($stream).' >>' . "\nstream\n".$stream."\nendstream";
    }
    $objects[2]='<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);$out="%PDF-1.4\n";$offsets=[0];
    foreach($objects as $id=>$object){$offsets[$id]=strlen($out);$out.=$id." 0 obj\n".$object."\nendobj\n";}$start=strlen($out);$out.='xref'."\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
    for($i=1;$i<=count($objects);$i++)$out.=sprintf('%010d 00000 n ',$offsets[$i])."\n";
    return $out.'trailer << /Size '.(count($objects)+1).' /Root 1 0 R >>'."\nstartxref\n".$start."\n%%EOF";
}
