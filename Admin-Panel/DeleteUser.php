<?Php
include '../config.php';
if (isset($_GET['id'])) {
    $userid = $_GET['id'];
    $sql = "UPDATE `user_data` set `blocked`='Yes' where `user_id`='$userid' ";
    $res = mysqli_query($con, $sql);

    if ($res > 0) {
        echo "<script>
                alert('User Deleted ! 🎉');
                window.location.href = 'users.php'; 
              </script>";
    } else {
        echo "failed to delete";
    }
}
