<?php
/**
 * KBoard 게시글 옵션
 * @link www.cosmosfarm.com
 * @copyright Copyright 2021 Cosmosfarm. All rights reserved.
 * @license http://www.gnu.org/licenses/gpl.html
 */
class KBContentOption {
	
	var $content_uid;
	var $row;
	
	public function __construct($content_uid=''){
		$this->row = array();
		if($content_uid){
			$this->initWithContentUID($content_uid);
		}
	}
	
	public function __get($key){
		$key = sanitize_key($key);
		return apply_filters('kboard_content_option_value', $this->decodeValue($key), $key, $this);
	}

	/** 목록에서는 필터가 값을 변경한 경우에만 저장 형식을 대체한다. */
	public function getListValue($key){
		if(!has_filter('kboard_content_option_value') && !has_filter('all')) return $this->row[$key];
		$value = $this->decodeValue($key);
		$filtered = apply_filters('kboard_content_option_value', $value, $key, $this);
		return $filtered === $value ? $this->row[$key] : $filtered;
	}

	private function decodeValue($key){
		$value = '';
		if(isset($this->row[$key])){
			$object = $this->row[$key];
			if(is_string($this->row[$key])){
				$object = @unserialize($this->row[$key], array('allowed_classes'=>false));
				// PHP가 생성하지 않는 이스케이프 문자열 형식은 중첩 값도 원문으로 유지한다.
				if($this->containsObject($object) || (strpos($this->row[$key], 'S:') !== false && serialize($object) !== $this->row[$key])){
					$object = false;
				}
			}
			if($object !== false){
				$value = $object;
			}
			else{
				$value = $this->row[$key];
			}
		}
		return $value;
	}

	/**
	 * 값 또는 중첩 배열에 객체가 포함되어 있는지 확인한다.
	 * @param mixed $value
	 * @return boolean
	 */
	private function containsObject($value){
		if(is_object($value)){
			return true;
		}
		if(is_array($value)){
			foreach($value as $item){
				if($this->containsObject($item)){
					return true;
				}
			}
		}
		return false;
	}
	
	public function __set($key, $value){
		global $wpdb, $cosmosfarm_migration_in_progress;
		if($this->content_uid){
			
			$key = sanitize_key($key);
			$this->row[$key] = $value;
			if(!is_array($value)){
				$value = esc_sql($value);
			}
			
			if($value != ''){
				$count = 0;
				if(!$cosmosfarm_migration_in_progress){
					$count = $wpdb->get_var("SELECT COUNT(*) FROM `{$wpdb->prefix}kboard_board_option` WHERE `content_uid`='$this->content_uid' AND `option_key`='$key'");
				}
				
				if(is_array($value)){
					if($count){
						$wpdb->query("DELETE FROM `{$wpdb->prefix}kboard_board_option` WHERE `content_uid`='$this->content_uid' AND `option_key`='$key'");
					}
					foreach($value as $option){
						if(is_array($option)){
							$option = serialize($option);
						}
						
						// 중첩 배열의 키와 문자열 길이를 보존하도록 직렬화한 뒤 바인딩한다.
						$wpdb->query($wpdb->prepare("INSERT INTO `{$wpdb->prefix}kboard_board_option` (`content_uid`, `option_key`, `option_value`) VALUES (%d, %s, %s)", $this->content_uid, $key, (string)$option));
					}
				}
				else{
					if($count){
						$wpdb->query("UPDATE `{$wpdb->prefix}kboard_board_option` SET `option_value`='$value' WHERE `content_uid`='$this->content_uid' AND `option_key`='$key'");
					}
					else{
						$wpdb->query("INSERT INTO `{$wpdb->prefix}kboard_board_option` (`content_uid`, `option_key`, `option_value`) VALUES ('$this->content_uid', '$key', '$value')");
					}
				}
			}
			else if(!$cosmosfarm_migration_in_progress){
				$wpdb->query("DELETE FROM `{$wpdb->prefix}kboard_board_option` WHERE `content_uid`='$this->content_uid' AND `option_key`='$key'");
			}
		}
	}
	
	public function initWithContentUID($content_uid){
		global $wpdb;
		$this->row = array();
		$this->content_uid = intval($content_uid);
		$results = $wpdb->get_results("SELECT * FROM `{$wpdb->prefix}kboard_board_option` WHERE `content_uid`='$this->content_uid' ORDER BY `uid` ASC");
		$wpdb->flush();
		
		$option_list = array();
		foreach($results as $row){
			if(!isset($option_list[$row->option_key])) $option_list[$row->option_key] = array();
			$option_list[$row->option_key][] = $row->option_value;
		}
		
		foreach($option_list as $option_key=>$option_value){
			if(count($option_value) > 1){
				$this->row[$option_key] = $option_value;
			}
			else{
				$this->row[$option_key] = $option_value[0];
			}
		}
	}
	
	public function toArray(){
		if($this->content_uid){
			return $this->row;
		}
		return array();
	}
}
