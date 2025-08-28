<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "todoapp");

if (!$conn) {
    $_SESSION['errors'] = "Connection error: " . mysqli_connect_error($conn);
}

// Get all tasks
$sql = "SELECT * FROM `tasks` ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

// Check if there's an edit request
$editing_task = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $edit_sql = "SELECT * FROM `tasks` WHERE `id` = '$edit_id'";
    $edit_result = mysqli_query($conn, $edit_sql);
    $editing_task = mysqli_fetch_assoc($edit_result);
    
    if (!$editing_task) {
        $_SESSION['errors'] = "Task does not exist!";
        header("location: index.php");
        die;
    }
}

// Handle task update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $task_id = $_POST['task_id'];
    $title = trim($_POST['title']);
    
    if (empty($title)) {
        $_SESSION['errors'] = "Task title is required";
    } else {
        $update_sql = "UPDATE `tasks` SET `title` = '$title' WHERE `id` = '$task_id'";
        if (mysqli_query($conn, $update_sql)) {
            $_SESSION['success'] = "Task updated successfully";
            header("location: index.php");
            die;
        } else {
            $_SESSION['errors'] = "Update error: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todo App</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            margin-top: 50px;
            margin-bottom: 50px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            color: #343a40;
        }
        .form-container {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        .task-list {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        .task-item {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
            transition: all 0.3s;
        }
        .task-item:last-child {
            border-bottom: none;
        }
        .task-item:hover {
            background-color: #f8f9fa;
        }
        .btn-action {
            margin-left: 5px;
        }
        .alert {
            border-radius: 8px;
        }
        .edit-form {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            border-left: 4px solid #007bff;
        }
        .task-id {
            background-color: #f0f0f0;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="header">Todo List Application</h1>
            </div>
            
            <div class="col-md-8 mx-auto">
                <!-- Add new task form -->
                <div class="form-container">
                    <h4 class="mb-4">Add New Task</h4>
                    <form action="handelers/store-task.php" method="POST" class="form">
                        <?php if(isset($_SESSION['success'])): ?>
                            <div class="alert alert-success text-center">
                                <?php 
                                    echo $_SESSION['success'];
                                    unset($_SESSION['success']);
                                ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(isset($_SESSION['errors'])): ?>
                            <div class="alert alert-danger text-center">
                                <?php 
                                    echo $_SESSION['errors'];
                                    unset($_SESSION['errors']);
                                ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <input type="text" name="title" class="form-control" placeholder="Enter new task here...">
                        </div>
                        <input type="submit" value="Add" class="btn btn-primary btn-block">
                    </form>
                </div>

                <!-- Tasks list -->
                <div class="task-list">
                    <h4 class="mb-4">Current Tasks</h4>
                    
                    <?php if(mysqli_num_rows($result) > 0): ?>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Task</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo $row['title']; ?></td>
                                        <td>
                                            <a href="handelers/delete-task.php?id=<?php echo $row['id']; ?>" class="btn btn-danger btn-action" title="Delete">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
                                            <a href="index.php?edit_id=<?php echo $row['id']; ?>" class="btn btn-info btn-action" title="Edit">
                                                <i class="fa-solid fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    
                                    <!-- Edit form -->
                                    <?php if(isset($_GET['edit_id']) && $_GET['edit_id'] == $row['id']): ?>
                                        <tr>
                                            <td colspan="3">
                                                <div class="edit-form mt-3">
                                                    <h5>Edit Task #<?php echo $row['id']; ?></h5>
                                                    <form method="POST" action="index.php">
                                                        <input type="hidden" name="task_id" value="<?php echo $row['id']; ?>">
                                                        <div class="form-group">
                                                            <input type="text" name="title" class="form-control" value="<?php echo $row['title']; ?>">
                                                        </div>
                                                        <div class="d-flex">
                                                            <input type="submit" name="update_task" value="Save Changes" class="btn btn-success mr-2">
                                                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fa-solid fa-clipboard-list fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No tasks available. Add a new task!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/js/bootstrap.min.js"></script>
</body>
</html>