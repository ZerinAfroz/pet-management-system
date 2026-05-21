<?php
function checkExists($DbConnect, $table, $column, $value) {
    $stmt = mysqli_prepare($DbConnect, "SELECT $column FROM $table WHERE $column = ?");
    mysqli_stmt_bind_param($stmt, "s", $value);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}
?>
