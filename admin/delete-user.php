<?php
include("../db.php");

$id=$_GET['id'];

$conn->query("DELETE FROM registration WHERE id='$id'");

header("Location: users.php");