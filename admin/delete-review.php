<?php
include("../db.php");

$id=$_GET['id'];

$conn->query("DELETE FROM reviews WHERE id='$id'");

header("Location: reviews.php");