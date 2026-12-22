<?php
require __DIR__.'/../includes/layout.php';
requireAdmin();
function rows($sql,$args=[]){$s=db()->prepare($sql);$s->execute($args);return $s->fetchAll();}
