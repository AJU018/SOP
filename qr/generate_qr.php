<?php

$id = $_GET['id'];

$url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=".$id;

header("Location: $url");

?>