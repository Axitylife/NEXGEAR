<?php
// Report columns are text by default. Numeric columns are identified by their index.
function downloadReport($name,$title,$head,$data,$numbers=[],$amounts=[]){
 $format=$_GET['format']??'';
 if(!in_array($format,['csv','xlsx'],true))return;
 session_write_close();
 $file='NEXGEAR_'.$name.'.'.$format;
 header('Cache-Control: private, no-store');
 header('Content-Disposition: attachment; filename="'.$file.'"');
 if($format==='csv'){
  header('Content-Type: text/csv; charset=UTF-8');
  $out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
  fputcsv($out,$head,';','"','',"\r\n");
  foreach($data as $row){
   $vals=array_values($row);
   foreach($vals as $i=>$v){
    if(in_array($i,$amounts,true))$vals[$i]=number_format((float)$v,2,',','');
    elseif(!in_array($i,$numbers,true)&&preg_match('/^[\s\x00-\x1f]*[=+@-]/u',(string)$v))$vals[$i]="'".$v;
   }
   fputcsv($out,$vals,';','"','',"\r\n");
  }
  fclose($out);exit;
 }
 $z=[];
 $main='http://schemas.openxmlformats.org/spreadsheetml/2006/main';
 $rel='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
 $rels='http://schemas.openxmlformats.org/package/2006/relationships';
 $z['[Content_Types].xml']='<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
 $z['_rels/.rels']='<Relationships xmlns="'.$rels.'"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>';
 $z['xl/workbook.xml']='<workbook xmlns="'.$main.'" xmlns:r="'.$rel.'"><sheets><sheet name="'.$title.'" sheetId="1" r:id="rId1"/></sheets></workbook>';
 $z['xl/_rels/workbook.xml.rels']='<Relationships xmlns="'.$rels.'"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/></Relationships>';
 $z['xl/styles.xml']='<styleSheet xmlns="'.$main.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF193759"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
 $sheet='<worksheet xmlns="'.$main.'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
 foreach($head as $i=>$label){
  $n=$i+1;$width=max(mb_strlen($label)+5,in_array($i,$numbers)?16:28);
  $sheet.='<col min="'.$n.'" max="'.$n.'" width="'.$width.'" customWidth="1"/>';
 }
 $sheet.='</cols><sheetData>';
 $line=0;
 $write=function($row)use(&$line,&$sheet,$numbers,$amounts){
  ++$line;$sheet.='<row r="'.$line.'"'.($line===1?' ht="24" customHeight="1"':'').'>';
  foreach(array_values($row) as $i=>$v){
   $ref=chr(65+$i).$line;
   if($line>1 && in_array($i,$numbers,true) && is_numeric($v)){
    $sheet.='<c r="'.$ref.'" s="'.(in_array($i,$amounts,true)?2:0).'"><v>'.$v.'</v></c>';
   }else{
    $text=htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',(string)$v),ENT_XML1|ENT_SUBSTITUTE,'UTF-8');
    $sheet.='<c r="'.$ref.'" s="'.($line===1?1:0).'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
   }
  }
  $sheet.='</row>';
 };
 $write($head);foreach($data as $row)$write($row);
 $z['xl/worksheets/sheet1.xml']=$sheet.'</sheetData><autoFilter ref="A1:'.chr(64+count($head)).$line.'"/></worksheet>';
 $archive=workbookZip($z);
 header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
 header('Content-Length: '.strlen($archive));echo $archive;exit;
}
// Small, standard ZIP32 container for the six fixed OOXML parts.
// Use raw DEFLATE, version 2.0, ASCII part names and no platform-specific extras.
function workbookZip(array $parts):string{
 $body=$directory='';
 $time=((int)date('G')<<11)|((int)date('i')<<5)|((int)date('s')>>1);
 $date=(((int)date('Y')-1980)<<9)|((int)date('n')<<5)|(int)date('j');
 foreach($parts as $name=>$raw){
  $bytes=gzdeflate($raw,6);
  $fields=pack('vvvvvVVVvv',20,0,8,$time,$date,crc32($raw),strlen($bytes),strlen($raw),strlen($name),0);
  $directory.=pack('Vv',0x02014b50,20).$fields.pack('vvvVV',0,0,0,0,strlen($body)).$name;
  $body.=pack('V',0x04034b50).$fields.$name.$bytes;
 }
 return $body.$directory.pack('VvvvvVVv',0x06054b50,0,0,count($parts),count($parts),strlen($directory),strlen($body),0);
}
function buttons(){
 echo '<button class="btn btn-light" name="format" value="csv">Скачать CSV</button> <button class="btn btn-light" name="format" value="xlsx">Скачать для Excel</button>';
}
