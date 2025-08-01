<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
    </ul>

    <?php 
    // Database Connection
    include('config.php');
    if(isset($_SESSION['campus'])) {
        $campus = $_SESSION['campus'];

        // Fetch all messages based on the campus
        $query = mysqli_query($con, "SELECT message, messagetime FROM tbmessages WHERE campus = '$campus' ORDER BY messagetime DESC");
        $messagecount = mysqli_num_rows($query);

        // Fetch all the messages
        $messages = [];
        while ($result = mysqli_fetch_assoc($query)) {
            $messages[] = $result;
        }
    } else {
        // Set default values if the 'campus' session variable is not set
        $messagecount = 0;
        $messages = [];
    }
    ?>
    
    <!-- Notification bar -->
    <ul class="navbar-nav ml-auto">
        <!-- Add a button for displaying messages -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="far fa-bell"></i>
                <span class="badge badge-warning navbar-badge"><?php echo $messagecount;?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right resizable-menu" style="max-height: 500px; overflow-y: auto;">
                <span class="dropdown-item dropdown-header">You have <?php echo $messagecount;?> messages</span>
                <div class="dropdown-divider"></div>
                <!-- Display each message -->
                <?php foreach ($messages as $msg) { ?>
                    <div class='dropdown-item'>
                        <i class="fas fa-envelope mr-2"></i> 
                        <div class='message-container'>
                            <div class='message-text'><?php echo substr($msg['message'], 0, 250) . '...'; ?></div>
                            <div class='message-time'><?php echo $msg['messagetime']; ?></div>
                            <a href="#" class="toggle-message">Show More</a>
                            <div class="full-text" class="static" style="display: none;"><?php echo $msg['message']; ?></div>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                <?php } ?>
                <a href="allMessages.php" class="dropdown-item dropdown-footer">See All Messages</a>
            </div>
        </li>
		
					<a href="find_mentors.php" class="dropdown-item">
        <i class="fas fa-user-tie mr-2"></i> Find Mentors
    </a>
    <a href="find_tutors.php" class="dropdown-item">
        <i class="fas fa-chalkboard-teacher mr-2"></i> Find Tutors
    </a>

        <li class="nav-item">
            <a class="nav-link" data-widget="fullscreen" href="#" role="button">
                <i class="fas fa-expand-arrows-alt"></i>
            </a>
        </li>
    </ul>
</nav>
<!-- /.navbar -->

<style>
    .message-container {
        display: flex;
        justify-content: flex-start;
        align-items: center;
        padding: 10px;
    }
    .message-text {
        max-width: 250px; /* Set the maximum width for the message text */
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .message-time {
        font-size: 12px;
        color: #999;
    }
    .resizable-menu {
        resize: both; /* Enables resizing */
        overflow: auto; /* Provides scrolling when content exceeds the size */
        min-width: 150px; /* Minimum width for the resizable block */
        max-width: 1000px; /* Maximum width for the resizable block */
        min-height: 50px; /* Minimum height for the resizable block */
        max-height: 400px; /* Maximum height for the resizable block */
        border: 1px solid #ccc; /* Border for the resizable block */
        padding: 5px; /* Padding inside the resizable block */
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.toggle-message').forEach(item => {
            item.addEventListener('click', event => {
                event.preventDefault();
                const fullText = event.target.nextElementSibling;
                event.target.style.display = 'none';
                fullText.style.display = 'block';
            });
        });
    });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dropdown = document.querySelector('.resizable-menu');

        // Function to check if the click is inside the dropdown
        function isClickedInsideDropdown(targetElement) {
            return dropdown.contains(targetElement);
        }

        // Event listener to toggle dropdown visibility on notification icon click
        document.querySelector('.navbar-nav .nav-link').addEventListener('click', function(event) {
            event.preventDefault();
            const dropdownMenu = this.nextElementSibling;
            dropdownMenu.classList.toggle('show');
        });

        // Event listener to handle window click
        window.addEventListener('click', function(event) {
            if (!isClickedInsideDropdown(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Event listener for Show More link
        document.querySelectorAll('.toggle-message').forEach(item => {
            item.addEventListener('click', event => {
                event.preventDefault();
                const fullText = event.target.nextElementSibling;
                event.target.style.display = 'none';
                fullText.style.display = 'block';
            });
        });

        // Event listener for dropdown resize
        dropdown.addEventListener('mousedown', function(event) {
            if (event.target.classList.contains('resizable-menu')) {
                const startWidth = this.offsetWidth;
                const startHeight = this.offsetHeight;
                const startX = event.clientX;
                const startY = event.clientY;

                function doResize(event) {
                    const width = startWidth + event.clientX - startX;
                    const height = startHeight + event.clientY - startY;
                    dropdown.style.width = width + 'px';
                    dropdown.style.height = height + 'px';
                }

                function stopResize() {
                    window.removeEventListener('mousemove', doResize);
                }

                // Prevent closing the dropdown during resize
                event.stopPropagation();

                window.addEventListener('mousemove', doResize);
                window.addEventListener('mouseup', stopResize);
            }
        });
    });
</script>
