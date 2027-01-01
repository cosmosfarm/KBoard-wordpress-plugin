<?php
/**
 * KBoard 댓글 템플릿 페이지 설정
 * @link www.cosmosfarm.com
 * @copyright Copyright 2021 Cosmosfarm. All rights reserved.
 * @license http://www.gnu.org/licenses/gpl.html
 */
class KBCommentTemplate {
	
	public function __construct(){
		$action = isset($_GET['action'])?$_GET['action']:'';
		switch($action){
			case 'kboard_comment_confirm': add_action('template_redirect', array($this, 'confirm')); break;
			case 'kboard_comment_edit': add_action('template_redirect', array($this, 'edit')); break;
		}
	}
	
	/**
	 * 댓글의 비밀번호 입력창을 출력한다.
	 */
	public function confirm(){
		$uid = isset($_GET['uid'])?intval($_GET['uid']):'';
		if(!$uid){
			die("<script>alert('".__('uid is required.', 'kboard-comments')."');window.close();</script>");
		}
		
		$comment = new KBComment();
		$comment->initWithUID($uid);
		
		if(!$comment->uid || !$comment->canReadDocument()){
			die("<script>alert('".__('Comment does not exist.', 'kboard-comments')."');window.close();</script>");
		}
		if(!$comment->getPassword() || ($comment->getBoard()->meta->use_prevent_comment_modify_delete == 1 && !$comment->isEditor())){
			die("<script>alert('".__('You do not have permission.', 'kboard-comments')."');window.close();</script>");
		}
		
		$commentURL = new KBCommentUrl();
		$commentURL->setCommentUID($comment->uid);
		
		$password = isset($_POST['password'])?$_POST['password']:'';
		if($password && (empty($_POST['kboard_comments_confirm_nonce']) || !wp_verify_nonce($_POST['kboard_comments_confirm_nonce'], 'kboard-comment-confirm-'.$uid))){
			wp_die(__('You do not have permission.', 'kboard-comments'));
		}
		
		if($password){
			if($comment->getPassword() && $comment->checkPassword($password)){
				$delete_url = $commentURL->getDeleteURL();
				
				// 비밀번호 nonce 추가
				$delete_url = add_query_arg('kboard-comments-delete-nonce', wp_create_nonce("kboard-comments-delete-{$comment->getPassword()}"), $delete_url);
				?>
				<!DOCTYPE html>
				<html <?php language_attributes()?>>
				<head>
					<meta charset="UTF-8">
					<meta name="robots" content="noindex,nofollow">
				</head>
				<body onload="document.kboard_comments_delete.submit()">
					<form method="post" action="<?php echo esc_attr($delete_url)?>" name="kboard_comments_delete">
						<input type="hidden" name="password" value="<?php echo esc_attr($comment->issueActionToken('delete'))?>">
					</form>
				</body>
				</html>
				<?php
				exit;
			}
		}
		
		$submit_action_url = $commentURL->getConfirmURL();
		
		include_once KBOARD_COMMENTS_DIR_PATH . '/template/confirm.php';
		exit;
	}
	
	/**
	 * 댓글의 편집창을 출력한다.
	 */
	public function edit(){
		$uid = isset($_GET['uid'])?intval($_GET['uid']):'';
		if(!$uid){
			die("<script>alert('".__('uid is required.', 'kboard-comments')."');window.close();</script>");
		}
		
		$comment = new KBComment();
		$comment->initWithUID($uid);
		
		if(!$comment->uid || !$comment->canReadDocument()){
			die("<script>alert('".__('Comment does not exist.', 'kboard-comments')."');window.close();</script>");
		}
		if((!$comment->getPassword() && !is_user_logged_in()) || ($comment->getBoard()->meta->use_prevent_comment_modify_delete == 1 && !$comment->isEditor())){
			die("<script>alert('".__('You do not have permission.', 'kboard-comments')."');window.close();</script>");
		}
		
		$password = isset($_POST['password'])?$_POST['password']:'';
		if($password && (empty($_POST['kboard_comments_confirm_nonce']) || !wp_verify_nonce($_POST['kboard_comments_confirm_nonce'], 'kboard-comment-confirm-'.$uid))){
			wp_die(__('You do not have permission.', 'kboard-comments'));
		}
		
		$is_editor = $comment->isEditor();
		if($is_editor || ($comment->getPassword() && $comment->checkPassword($password))){
			$commentURL = new KBCommentUrl();
			$commentURL->setCommentUID($comment->uid);
			$submit_action_url = $commentURL->getUpdateURL();
			
			if($comment->getPassword() && !$is_editor){
				// 비밀번호 nonce 추가
				$submit_action_url = add_query_arg('kboard-comments-update-nonce', wp_create_nonce("kboard-comments-update-{$comment->getPassword()}"), $submit_action_url);
			}
			
			$edit_password = $is_editor ? '' : $comment->issueActionToken('update');
			include_once KBOARD_COMMENTS_DIR_PATH . '/template/edit.php';
		}
		else{
			if($password && !$comment->checkPassword($password, false)){
				die("<script>alert('".__('You do not have permission.', 'kboard-comments')."');history.go(-1);</script>");
			}
			$commentURL = new KBCommentUrl();
			$commentURL->setCommentUID($comment->uid);
			$submit_action_url = $commentURL->getEditURL();
			include_once KBOARD_COMMENTS_DIR_PATH . '/template/confirm.php';
		}
		exit;
	}
}
?>
