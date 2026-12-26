<?php
// Start PHP session only when needed (authenticated user, POST request, or admin/auth/contact route)
// Keeps public blog pages stateless for Googlebot & anonymous readers (zero Set-Cookie, fast CDN/browser caching)
$_bk_script = basename($_SERVER['PHP_SELF'] ?? '');
$_bk_session_pages = [
   'login.php', 'dashboard.php', 'analytics_dashboard.php', 'ajax-get-chart-data.php',
   'posts.php', 'create-post.php', 'edit-post.php', 'admin-categories.php',
   'admin-users.php', 'admin-comments.php', 'settings.php', 'process.php', 'contact.php'
];
$_bk_needs_session = (
   ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ||
   in_array($_bk_script, $_bk_session_pages, true) ||
   isset($_COOKIE[session_name()]) ||
   isset($_COOKIE['cookname']) ||
   isset($_GET['msg'])
);
if ($_bk_needs_session) {
   session_start();
} else {
   if (!headers_sent()) {
      header('Cache-Control: public, max-age=300, stale-while-revalidate=3600');
   }
}

require_once(__DIR__ . "/database.php");
require_once(__DIR__ . "/mailer.php");
require_once(__DIR__ . "/form.php");
require_once(dirname(__DIR__) . "/seo_helpers.php");

$form = new Form;

class Session
{
   var $username;
   var $userid;
   var $userlevel;
   var $time;
   var $logged_in;
   var $userinfo = array();
   var $url;
   var $referrer;

   function __construct()
   {
      date_default_timezone_set('Asia/Karachi');
      $this->time = time();
      $this->startSession();
   }

   function startSession()
   {
      global $database;
      
      $this->logged_in = $this->checkLogin();

      if (!$this->logged_in) {
         $this->username = $_SESSION['username'] = GUEST_NAME;
         $this->userlevel = GUEST_LEVEL;
         if (TRACK_VISITORS) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $database->addActiveGuest($ip, $this->time);
         }
      } else {
         if (TRACK_VISITORS) {
            $database->addActiveUser($this->username, $this->time);
         }
      }

      if (TRACK_VISITORS) {
         $database->removeInactiveUsers();
         $database->removeInactiveGuests();
      }

      if (isset($_SESSION['url'])) {
         $this->referrer = $_SESSION['url'];
      } else {
         $this->referrer = "/";
      }

      $this->url = $_SESSION['url'] = $_SERVER['PHP_SELF'];
   }

   function checkLogin()
   {
      global $database;
      $current_time = time();

      if (isset($_COOKIE['cookname']) && isset($_COOKIE['cookid'])) {
         $_SESSION['username'] = $_COOKIE['cookname'];
         $_SESSION['userid'] = $_COOKIE['cookid'];
         $_SESSION['login_time'] = $_SESSION['login_time'] ?? $current_time;
      }

      if (isset($_SESSION['username']) && isset($_SESSION['userid']) && $_SESSION['username'] != GUEST_NAME) {
         if ($database->confirmUserID($_SESSION['username'], $_SESSION['userid']) != 0) {
            $this->logout();
            return false;
         }

         $this->userinfo = $database->getUserInfo($_SESSION['username']);
         $this->username = $this->userinfo['username'];
         $this->userid = $_SESSION['userid'];
         $this->userlevel = $this->userinfo['userlevel'];
         return true;
      }

      return false;
   }

   function login($subuser, $subpass)
   {
      global $database, $form;

      if (!$subuser || trim($subuser) === '') {
         $form->setError("user", "* Username or Reg No not entered");
      }
      if (!$subpass) {
         $form->setError("pass", "* Password not entered");
      }
      if ($form->num_errors > 0) return false;

      $result = $database->confirmUserPass($subuser, $subpass);

      if ($result == 1) {
         $form->setError("user", "* User not found");
         return false;
      }
      if ($result == 2) {
         $form->setError("pass", "* Invalid password");
         return false;
      }

      $this->userinfo = $database->loginsession($subuser);
      $this->username = $_SESSION['username'] = $this->userinfo['username'];
      $this->userid = $_SESSION['userid'] = $this->generateRandID();
      $this->userlevel = $this->userinfo['userlevel'];

      $database->updateUserField($this->username, "userid", $this->userid);
      $database->updateUserField($this->username, "last_login", date("Y-m-d H:i:s"));
      $database->addActiveUser($this->username, $this->time);
      $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
      $database->removeActiveGuest($ip);

      $_SESSION['login_time'] = time();

      setcookie("cookname", $this->username, time() + COOKIE_EXPIRE, COOKIE_PATH);
      setcookie("cookid", $this->userid, time() + COOKIE_EXPIRE, COOKIE_PATH);

      return true;
   }

   function logout()
   {
      global $database;
      if (isset($_COOKIE['cookname']) && isset($_COOKIE['cookid'])) {
         setcookie("cookname", "", time() - COOKIE_EXPIRE, COOKIE_PATH);
         setcookie("cookid", "", time() - COOKIE_EXPIRE, COOKIE_PATH);
      }

      unset($_SESSION['username']);
      unset($_SESSION['userid']);
      session_unset();
      session_destroy();

      $this->logged_in = false;
      $database->removeActiveUser($this->username);
      $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
      $database->addActiveGuest($ip, $this->time);
      
      $this->username = GUEST_NAME;
      $this->userlevel = GUEST_LEVEL;
   }

   function generateRandID()
   {
      return md5($this->generateRandStr(16));
   }

   function generateRandStr($length)
   {
      $randstr = "";
      for ($i = 0; $i < $length; $i++) {
         $randnum = mt_rand(0, 61);
         if ($randnum < 10) {
            $randstr .= chr($randnum + 48);
         } else if ($randnum < 36) {
            $randstr .= chr($randnum + 55);
         } else {
            $randstr .= chr($randnum + 61);
         }
      }
      return $randstr;
   }

   function addcategory($category)
   {
      global $database, $form;
      if (empty($category)) {
         $form->setError("category", "* Category is required");
         return 1;
      }
      $result = $database->addcategory($category);
      if ($result === 'duplicate') return 3; // duplicate
      return $result ? 0 : 2;
   }

   function edit_category($id, $category)
   {
      global $database;
      return $database->edit_category($id, $category);
   }

   function createSlug($string)
   {
      return bk_slugify($string);
   }

   function addpost($data, $thumbnail)
   {
      global $database, $form;
      if (empty($data['title'])) $form->setError("title", "* Title is required");
      if (empty($data['category_id'])) $form->setError("category_id", "* Category is required");
      if (empty($data['content'])) $form->setError("content", "* Content is required");

      // ── Resolve author: support explicit author_id from form dropdown ────
      // If an author_id is submitted from the create-post form (admin selecting
      // a specific author), look up that user's info and use their display_name
      // and numeric id as the real author. Otherwise fall back to session user.
      $selected_author_id = !empty($data['author_id']) ? (int)$data['author_id'] : 0;
      if ($selected_author_id > 0) {
         $author_row = mysqli_fetch_assoc($database->query("SELECT id, username, display_name, registration_no FROM users WHERE id = $selected_author_id LIMIT 1"));
      } else {
         $author_row = null;
      }

      if ($author_row) {
         // Use selected user's display_name as the stored author name
         $author_name  = !empty($author_row['display_name']) ? $author_row['display_name'] : $author_row['username'];
         $author_db_id = (int)$author_row['id'];
      } else {
         // Fall back to currently logged-in user
         $author_name  = !empty($this->userinfo['display_name']) ? $this->userinfo['display_name'] : $this->username;
         $author_db_id = !empty($this->userinfo['id']) ? (int)$this->userinfo['id'] : 0;
      }

      // ── Server-side duplicate submission guard ────────────────────────────
      if (!empty($data['title'])) {
         $esc_title = mysqli_real_escape_string($database->connection, trim($data['title']));
         $esc_author = mysqli_real_escape_string($database->connection, $author_name);
         $recent_check = $database->query(
            "SELECT id FROM `posts` WHERE `title` = '$esc_title' AND (`author` = '$esc_author' OR `author_id` = $author_db_id) AND `created_at` >= NOW() - INTERVAL 60 SECOND LIMIT 1"
         );
         if ($recent_check && mysqli_num_rows($recent_check) > 0) {
            $dup = mysqli_fetch_assoc($recent_check);
            header("Location: posts.php?msg=duplicate&dup_id=" . (int)$dup['id']);
            exit();
         }
      }

      $featured_image = "";
      if ($thumbnail && $thumbnail['error'] === UPLOAD_ERR_OK) {
         require_once __DIR__ . "/../seo_helpers.php";
         $uploaded = bk_process_uploaded_image($thumbnail, 'images/posts/');
         if ($uploaded) {
            $featured_image = $uploaded;
         }
      }

      // Draft fallback logic: Force draft if mandatory fields are missing
      $status = $data['status'] ?? 'Draft';
      if ($status == 'Published') {
         if (empty($data['title']) || empty($data['category_id']) || empty($data['content'])) {
            $status = 'Draft';
         }
      }

      if ($form->num_errors > 0) return 1;

      $post_data = [
         'title' => $data['title'],
         'slug' => !empty($data['slug']) ? $this->createSlug($data['slug']) : $this->createSlug($data['title']),
         'content' => $data['content'],
         'excerpt' => $data['excerpt'],
         'category_id' => $data['category_id'],
         'author' => $author_name,
         'author_id' => $author_db_id,
         'status' => $status,
         'featured_image' => $featured_image,
         'meta_title' => $data['meta_title'],
         'meta_description' => $data['meta_description'],
         'tags' => $data['tags'],
         'is_featured' => (!empty($data['is_featured']) && ($data['is_featured'] == '1' || $data['is_featured'] == 'on' || $data['is_featured'] === 1)) ? 1 : 0,
         'published_at' => !empty($data['published_at']) ? trim($data['published_at']) : null
      ];

      return $database->addpost($post_data) ? 0 : 2;
   }

   function edit_post($id, $data, $thumbnail)
   {
      global $database, $form;
      $id = (int)$id;
      $post = mysqli_fetch_assoc($database->query("SELECT author, author_id FROM posts WHERE id = $id"));
      if (!$post) return 2;
      
      // Permission Check: Admin (userlevel >= 1) or Author can edit
      $current_uid = (int)($this->userinfo['id'] ?? 0);
      $post_author_id = (int)($post['author_id'] ?? 0);
      $is_author = ($post_author_id > 0 && $post_author_id === $current_uid)
          || ($post['author'] === ($this->userinfo['registration_no'] ?? ''))
          || ($post['author'] === ($this->userinfo['username'] ?? ''))
          || (!empty($this->userinfo['display_name']) && $post['author'] === $this->userinfo['display_name']);
      if ($this->userlevel < 1 && !$is_author) {
         return 2;
      }

      if (empty($data['title'])) $form->setError("title", "* Title is required");
      
      $post_data = [
         'title' => $data['title'],
         'slug' => !empty($data['slug']) ? $this->createSlug($data['slug']) : $this->createSlug($data['title']),
         'content' => $data['content'],
         'excerpt' => $data['excerpt'],
         'category_id' => $data['category_id'],
         'status' => $data['status'],
         'meta_title' => $data['meta_title'],
         'meta_description' => $data['meta_description'],
         'tags' => $data['tags'],
         'is_featured' => (!empty($data['is_featured']) && ($data['is_featured'] == '1' || $data['is_featured'] == 'on' || $data['is_featured'] === 1)) ? 1 : 0,
         'published_at' => !empty($data['published_at']) ? trim($data['published_at']) : null
      ];

      // Handle author assignment if provided
      if (!empty($data['author_id'])) {
         $author_id_int = (int)$data['author_id'];
         $u_row = $database->getUserInfoById($author_id_int);
         if ($u_row) {
            $post_data['author_id'] = (int)$u_row['id'];
            $post_data['author'] = !empty($u_row['display_name']) ? trim($u_row['display_name']) : $u_row['username'];
         }
      }

      $featured_image = "";
      if ($thumbnail && $thumbnail['error'] === UPLOAD_ERR_OK) {
         require_once __DIR__ . "/../seo_helpers.php";
         $uploaded = bk_process_uploaded_image($thumbnail, 'images/posts/');
         if ($uploaded) {
            $featured_image = $uploaded;
            $post_data['featured_image'] = $uploaded;
         }
      }

      // Check existing image if no new one uploaded
      if (empty($featured_image)) {
         $existing = $database->query("SELECT featured_image FROM posts WHERE id = $id");
         if ($row = mysqli_fetch_assoc($existing)) {
            $featured_image = $row['featured_image'];
         }
      }

      // Draft fallback logic: Force draft if mandatory fields are missing
      if (($data['status'] ?? '') == 'Published') {
         if (empty($data['title']) || empty($data['category_id']) || empty($data['content'])) {
            $post_data['status'] = 'Draft';
         }
      }

      if ($form->num_errors > 0) return 1;
      return $database->updatepost($id, $post_data) ? 0 : 2;
   }

   function addadmin($name, $mobile_no, $email, $level = 1)
   {
      global $database, $form;
      if (empty($name)) $form->setError("name", "* Name is required");
      if (empty($mobile_no)) $form->setError("mobile_no", "* Mobile number is required");
      if (empty($email)) $form->setError("email", "* Email is required");

      if ($form->num_errors > 0) return 1;
      return $database->addadmin($name, $mobile_no, $email, $level) ? 0 : 2;
   }

   function edit_admin($username, $name, $mobile_no, $email, $userlevel)
   {
      global $database;
      $name = trim($name);
      $database->updateUserField($username, 'display_name', $name);
      $database->updateUserField($username, 'phone', $mobile_no);
      $database->updateUserField($username, 'email', $email);
      $database->updateUserField($username, 'userlevel', $userlevel);

      // Immediately refresh logged-in session userinfo if updating self
      if ($this->username === $username) {
         $this->userinfo = $database->getUserInfo($username);
      }
      return 0;
   }

   function delete_post($id) { 
      global $database; 
      $id = (int)$id;
      $post = mysqli_fetch_assoc($database->query("SELECT author, author_id FROM posts WHERE id = $id"));
      if (!$post) return false;
      $current_uid = (int)($this->userinfo['id'] ?? 0);
      $post_author_id = (int)($post['author_id'] ?? 0);
      $is_author = ($post_author_id > 0 && $post_author_id === $current_uid)
          || ($post['author'] === ($this->userinfo['registration_no'] ?? ''))
          || ($post['author'] === ($this->userinfo['username'] ?? ''))
          || (!empty($this->userinfo['display_name']) && $post['author'] === $this->userinfo['display_name']);
      if ($this->userlevel < 1 && !$is_author) return false;
      return $database->delete_post($id); 
   }
   function delete_category($id) { global $database; return $database->delete_category($id); }
   function delete_user($username) { global $database; return $database->delete_user($username); }

   function change_accountdetails($username, $displayname, $email, $phone, $profile_image = null)
   {
      global $database, $form;
      $displayname = trim($displayname);
      if (empty($displayname)) $form->setError("displayname", "* Display name is required");
      if (empty($email)) $form->setError("email", "* Email is required");

      if ($form->num_errors > 0) return 1;

      // Preserve exact case combinations (uppercase, lowercase, mixed)
      $database->updateUserField($username, 'display_name', $displayname);
      $database->updateUserField($username, 'email', $email);
      $database->updateUserField($username, 'phone', $phone);

      if ($profile_image && $profile_image['error'] === UPLOAD_ERR_OK) {
         $img_name = time() . "_" . $profile_image['name'];
         $target = "images/profiles/" . $img_name;
         if (!is_dir("images/profiles")) mkdir("images/profiles", 0777, true);
         if (move_uploaded_file($profile_image['tmp_name'], $target)) {
            $database->updateUserField($username, 'profile_image', $img_name);
         }
      }
      
      // Update session userinfo immediately
      if ($this->username === $username) {
         $this->userinfo = $database->getUserInfo($username);
      }
      return 0;
   }

   function changepassword($username, $curpass, $newpass)
   {
      global $database, $form;
      if (empty($curpass)) $form->setError("curpass", "* Current password is required");
      if (empty($newpass)) $form->setError("newpass", "* New password is required");

      if ($form->num_errors > 0) return 1;

      if ($database->confirmUserPass($username, $curpass) != 0) {
         $form->setError("curpass", "* Incorrect current password");
         return 1;
      }

      $hashed_pass = password_hash($newpass, PASSWORD_DEFAULT);
      return $database->updateUserField($username, 'password', $hashed_pass) ? 0 : 2;
   }
}


$session = new Session;
?>
