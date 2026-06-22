<?php

require_once( 'xmlrpc.php' );
require_once( 'cache.php');

class rTorrentSettings
{
	public $hash = "rtorrent.dat";
	public $modified = false;
	public $linkExist = false;
	public $badXMLRPCVersion = true;
	public $directory = '/tmp';
	public $session = null;
	public $gid = array();
	public $uid = -1;
	public $iVersion = null;
	public $version;
	public $libVersion;
	public $apiVersion = 0;
	public $plugins = array();
	public $hooks = array();
	public $aliases = array();
	public $started = 0;
	public $server = '';
	public $portRange = '6890-6999';
	public $port = '6890';
	public $bind = '0.0.0.0';
	public $idNotFound = false;
	public $home = '';
	public $tz = null;
	public $ip = '0.0.0.0';

	static private $theSettings = null;

	private $ratioCmds = array
	(
		"view",          
		"view.set",
		"ratio.min",
		"ratio.min.set",
		"ratio.max",
		"ratio.max.set",
		"ratio.upload",
		"ratio.upload.set",
	);

	private function __construct()
    	{
    		if( array_key_exists("browser_timezone",$_COOKIE) )
    		{
			$this->tz = $_COOKIE["browser_timezone"];
		}
	}

	private function __clone()
    	{
    	}

	public function registerPlugin($plugin,$data = true)
	{
		$this->plugins[$plugin] = $data;
	}
	public function unregisterPlugin($plugin)
	{
		unset($this->plugins[$plugin]);
	}
	public function getPluginData($plugin)
	{
		$ret = null;
		if(array_key_exists($plugin,$this->plugins))
			$ret = $this->plugins[$plugin];
		return($ret);
	}
	public function isPluginRegistered($plugin)
	{
		return(array_key_exists($plugin,$this->plugins));
	}

	public function registerEventHook( $plugin, $ename, $level = 10, $save = false )
	{
		$subject = array
		(
			"name" => $plugin,
			"level" => $level,
		);

		$sort = function ($a,$b) 
		{ 
			$lvl1 = (float) $a["level"];
			$lvl2 = (float) $b["level"];
			return( $lvl1 > $lvl2 ? 1 : 
				($lvl1 < $lvl2 ? -1 : strcmp($a["name"], $b["name"]) ));
		};

		if(is_array($ename))
		{
			foreach( $ename as $name )
			{
				$this->hooks[$name][] = $subject;
				usort( $this->hooks[$name], $sort );
			}
		}
		else
		{
			$this->hooks[$ename][] = $subject;
			usort( $this->hooks[$ename], $sort );
		}
		// hooks with lesser level runs first
		if( $save )
		{
			$this->store();
		}
	}
	protected function unregisterEventHookPrim( $plugin, $ename )
	{
	        if( array_key_exists($ename, $this->hooks) )
	        {
			for( $i = 0; $i<count($this->hooks[$ename]); $i++ )
			{
				if($this->hooks[$ename][$i] == $plugin)
				{
					unset($this->hooks[$ename][$i]);
					if( empty($this->hooks[$ename]) )
					{
						unset($this->hooks[$ename]);
					}
					break;
				}
			}
		}
	}
	public function unregisterEventHook( $plugin, $ename, $save = true )
	{
		if(is_array($ename))
		{
			foreach( $ename as $name )
			{
				$this->unregisterEventHookPrim( $plugin, $name );
			}
		}
		else
		{
			$this->unregisterEventHookPrim( $plugin, $ename );
		}
		if( $save )
		{
			$this->store();
		}
	}
	public function pushEvent( $ename, $prm )
	{
		if( array_key_exists($ename,$this->hooks))
		{
			$prm = array($prm);
			foreach( $this->hooks[$ename] as $hook )
			{
				$file = dirname(__FILE__).'/../plugins/'.$hook['name'].'/hooks.php';
				if(is_file($file))
				{
					require_once( $file );
					$func = str_replace('-', '_', $hook['name']).'Hooks::On'.$ename;
					if(is_callable( $func ) && 
						(call_user_func_array($func,$prm)==true))
					{
						break;
					}
				}
			}
		}
	}

	public function store()
	{
		$cache = new rCache();
		return($cache->set($this));
	}
	static public function get( $create = false )
	{
		if(is_null(self::$theSettings))
		{
			self::$theSettings = new rTorrentSettings();
			if($create)
				self::$theSettings->obtain();
			else
			{
				$cache = new rCache();
				$cache->get(self::$theSettings);
			}
		}
		return(self::$theSettings);
	}
	public function obtain()
	{
		$req = new rXMLRPCRequest( new rXMLRPCCommand("system.client_version") );
		if($req->run() && count($req->val))
		{
			$this->linkExist = true;
			$this->version = $req->val[0];
			$parts = explode('.', $this->version);
			$this->iVersion = 0;
			for($i = 0; $i<count($parts); $i++)
				$this->iVersion = ($this->iVersion<<8) + $parts[$i];
$this->aliases = [
'd.set_peer_exchange' 		=> [ "name" => 'd.peer_exchange.set', 'prm'=>0 ],
'd.set_connection_seed'		=> [ "name" => 'd.connection_seed.set', 'prm'=>0 ],
'create_link'			=> [ 'name' => 'd.create_link', 'prm' => 0 ],
'd.get_base_filename'		=> [ 'name' => 'd.base_filename', 'prm' => 0 ],
'd.get_base_path'		=> [ 'name' => 'd.base_path', 'prm' => 0 ],
'd.get_bitfield'		=> [ 'name' => 'd.bitfield', 'prm' => 0 ],
'd.get_bytes_done'		=> [ 'name' => 'd.bytes_done', 'prm' => 0 ],
'd.get_chunk_size'		=> [ 'name' => 'd.chunk_size', 'prm' => 0 ],
'd.get_chunks_hashed'		=> [ 'name' => 'd.chunks_hashed', 'prm' => 0 ],
'd.get_complete'		=> [ 'name' => 'd.complete', 'prm' => 0 ],
'd.get_completed_bytes'		=> [ 'name' => 'd.completed_bytes', 'prm' => 0 ],
'd.get_completed_chunks'	=> [ 'name' => 'd.completed_chunks', 'prm' => 0 ],
'd.get_connection_current'	=> [ 'name' => 'd.connection_current', 'prm' => 0 ],
'd.get_connection_leech'	=> [ 'name' => 'd.connection_leech', 'prm' => 0 ],
'd.get_connection_seed'		=> [ 'name' => 'd.connection_seed', 'prm' => 0 ],
'd.get_creation_date'		=> [ 'name' => 'd.creation_date', 'prm' => 0 ],
'd.get_custom'			=> [ 'name' => 'd.custom', 'prm' => 0 ],
'd.get_custom1'			=> [ 'name' => 'd.custom1', 'prm' => 0 ],
'd.get_custom2'			=> [ 'name' => 'd.custom2', 'prm' => 0 ],
'd.get_custom3'			=> [ 'name' => 'd.custom3', 'prm' => 0 ],
'd.get_custom4'			=> [ 'name' => 'd.custom4', 'prm' => 0 ],
'd.get_custom5'			=> [ 'name' => 'd.custom5', 'prm' => 0 ],
'd.get_custom_throw'		=> [ 'name' => 'd.custom_throw', 'prm' => 0 ],
'd.get_directory'		=> [ 'name' => 'd.directory', 'prm' => 0 ],
'd.get_directory_base'		=> [ 'name' => 'd.directory_base', 'prm' => 0 ],
'd.get_down_rate'		=> [ 'name' => 'd.down.rate', 'prm' => 0 ],
'd.get_down_total'		=> [ 'name' => 'd.down.total', 'prm' => 0 ],
'd.get_free_diskspace'		=> [ 'name' => 'd.free_diskspace', 'prm' => 0 ],
'd.get_hash'			=> [ 'name' => 'd.hash', 'prm' => 0 ],
'd.get_hashing'			=> [ 'name' => 'd.hashing', 'prm' => 0 ],
'd.get_hashing_failed'		=> [ 'name' => 'd.hashing_failed', 'prm' => 0 ],
'd.get_ignore_commands'		=> [ 'name' => 'd.ignore_commands', 'prm' => 0 ],
'd.get_left_bytes'		=> [ 'name' => 'd.left_bytes', 'prm' => 0 ],
'd.get_loaded_file'		=> [ 'name' => 'd.loaded_file', 'prm' => 0 ],
'd.get_local_id'		=> [ 'name' => 'd.local_id', 'prm' => 0 ],
'd.get_local_id_html'		=> [ 'name' => 'd.local_id_html', 'prm' => 0 ],
'd.get_max_file_size'		=> [ 'name' => 'd.max_file_size', 'prm' => 0 ],
'd.get_max_size_pex'		=> [ 'name' => 'd.max_size_pex', 'prm' => 0 ],
'd.get_message'			=> [ 'name' => 'd.message', 'prm' => 0 ],
'd.get_mode'			=> [ 'name' => 'd.mode', 'prm' => 0 ],
'd.get_name'			=> [ 'name' => 'd.name', 'prm' => 0 ],
'd.get_peer_exchange'		=> [ 'name' => 'd.peer_exchange', 'prm' => 0 ],
'd.get_peers_accounted'		=> [ 'name' => 'd.peers_accounted', 'prm' => 0 ],
'd.get_peers_complete'		=> [ 'name' => 'd.peers_complete', 'prm' => 0 ],
'd.get_peers_connected'		=> [ 'name' => 'd.peers_connected', 'prm' => 0 ],
'd.get_peers_max'		=> [ 'name' => 'd.peers_max', 'prm' => 0 ],
'd.get_peers_min'		=> [ 'name' => 'd.peers_min', 'prm' => 0 ],
'd.get_peers_not_connected'	=> [ 'name' => 'd.peers_not_connected', 'prm' => 0 ],
'd.get_priority'		=> [ 'name' => 'd.priority', 'prm' => 0 ],
'd.get_priority_str'		=> [ 'name' => 'd.priority_str', 'prm' => 0 ],
'd.get_ratio'			=> [ 'name' => 'd.ratio', 'prm' => 0 ],
'd.get_size_bytes'		=> [ 'name' => 'd.size_bytes', 'prm' => 0 ],
'd.get_size_chunks'		=> [ 'name' => 'd.size_chunks', 'prm' => 0 ],
'd.get_size_files'		=> [ 'name' => 'd.size_files', 'prm' => 0 ],
'd.get_size_pex'		=> [ 'name' => 'd.size_pex', 'prm' => 0 ],
'd.get_skip_rate'		=> [ 'name' => 'd.skip.rate', 'prm' => 0 ],
'd.get_skip_total'		=> [ 'name' => 'd.skip.total', 'prm' => 0 ],
'd.get_state'			=> [ 'name' => 'd.state', 'prm' => 0 ],
'd.get_state_changed'		=> [ 'name' => 'd.state_changed', 'prm' => 0 ],
'd.get_state_counter'		=> [ 'name' => 'd.state_counter', 'prm' => 0 ],
'd.get_throttle_name'		=> [ 'name' => 'd.throttle_name', 'prm' => 0 ],
'd.get_tied_to_file'		=> [ 'name' => 'd.tied_to_file', 'prm' => 0 ],
'd.get_tracker_focus'		=> [ 'name' => 'd.tracker_focus', 'prm' => 0 ],
'd.get_tracker_numwant'		=> [ 'name' => 'd.tracker_numwant', 'prm' => 0 ],
'd.get_tracker_size'		=> [ 'name' => 'd.tracker_size', 'prm' => 0 ],
'd.get_up_rate'			=> [ 'name' => 'd.up.rate', 'prm' => 0 ],
'd.get_up_total'		=> [ 'name' => 'd.up.total', 'prm' => 0 ],
'd.get_uploads_max'		=> [ 'name' => 'd.uploads_max', 'prm' => 0 ],
'd.multicall'			=> [ 'name' => 'd.multicall2', 'prm' => 1 ],
'd.set_connection_current'	=> [ 'name' => 'd.connection_current.set', 'prm' => 0 ],
'd.set_custom'			=> [ 'name' => 'd.custom.set', 'prm' => 0 ],
'd.set_custom1'			=> [ 'name' => 'd.custom1.set', 'prm' => 0 ],
'd.set_custom2'			=> [ 'name' => 'd.custom2.set', 'prm' => 0 ],
'd.set_custom3'			=> [ 'name' => 'd.custom3.set', 'prm' => 0 ],
'd.set_custom4'			=> [ 'name' => 'd.custom4.set', 'prm' => 0 ],
'd.set_custom5'			=> [ 'name' => 'd.custom5.set', 'prm' => 0 ],
'd.set_directory'		=> [ 'name' => 'd.directory.set', 'prm' => 0 ],
'd.set_directory_base'		=> [ 'name' => 'd.directory_base.set', 'prm' => 0 ],
'd.set_hashing_failed'		=> [ 'name' => 'd.hashing_failed.set', 'prm' => 0 ],
'd.set_ignore_commands'		=> [ 'name' => 'd.ignore_commands.set', 'prm' => 0 ],
'd.set_max_file_size'		=> [ 'name' => 'd.max_file_size.set', 'prm' => 0 ],
'd.set_message'			=> [ 'name' => 'd.message.set', 'prm' => 0 ],
'd.set_peers_max'		=> [ 'name' => 'd.peers_max.set', 'prm' => 0 ],
'd.set_peers_min'		=> [ 'name' => 'd.peers_min.set', 'prm' => 0 ],
'd.set_priority'		=> [ 'name' => 'd.priority.set', 'prm' => 0 ],
'd.set_throttle_name'		=> [ 'name' => 'd.throttle_name.set', 'prm' => 0 ],
'd.set_tied_to_file'		=> [ 'name' => 'd.tied_to_file.set', 'prm' => 0 ],
'd.set_tracker_numwant'		=> [ 'name' => 'd.tracker_numwant.set', 'prm' => 0 ],
'd.set_uploads_max'		=> [ 'name' => 'd.uploads_max.set', 'prm' => 0 ],
'execute'			=> [ 'name' => 'execute', 'prm' => 1 ],
'execute_capture'		=> [ 'name' => 'execute.capture', 'prm' => 1 ],
'execute_capture_nothrow'	=> [ 'name' => 'execute.capture_nothrow', 'prm' => 1 ],
'execute_nothrow'		=> [ 'name' => 'execute.nothrow', 'prm' => 1 ],
'execute_raw'			=> [ 'name' => 'execute.raw', 'prm' => 1 ],
'execute_raw_nothrow'		=> [ 'name' => 'execute.raw_nothrow', 'prm' => 1 ],
'execute_throw'			=> [ 'name' => 'execute.throw', 'prm' => 1 ],
'f.get_completed_chunks'	=> [ 'name' => 'f.completed_chunks', 'prm' => 0 ],
'f.get_frozen_path'		=> [ 'name' => 'f.frozen_path', 'prm' => 0 ],
'f.get_last_touched'		=> [ 'name' => 'f.last_touched', 'prm' => 0 ],
'f.get_match_depth_next'	=> [ 'name' => 'f.match_depth_next', 'prm' => 0 ],
'f.get_match_depth_prev'	=> [ 'name' => 'f.match_depth_prev', 'prm' => 0 ],
'f.get_offset'			=> [ 'name' => 'f.offset', 'prm' => 0 ],
'f.get_path'			=> [ 'name' => 'f.path', 'prm' => 0 ],
'f.get_path_components'		=> [ 'name' => 'f.path_components', 'prm' => 0 ],
'f.get_path_depth'		=> [ 'name' => 'f.path_depth', 'prm' => 0 ],
'f.get_priority'		=> [ 'name' => 'f.priority', 'prm' => 0 ],
'f.get_range_first'		=> [ 'name' => 'f.range_first', 'prm' => 0 ],
'f.get_range_second'		=> [ 'name' => 'f.range_second', 'prm' => 0 ],
'f.get_size_bytes'		=> [ 'name' => 'f.size_bytes', 'prm' => 0 ],
'f.get_size_chunks'		=> [ 'name' => 'f.size_chunks', 'prm' => 0 ],
'f.set_priority'		=> [ 'name' => 'f.priority.set', 'prm' => 0 ],
'fi.get_filename_last'		=> [ 'name' => 'fi.filename_last', 'prm' => 0 ],
'get_bind'			=> [ 'name' => 'network.bind_address', 'prm' => 0 ],
'get_check_hash'		=> [ 'name' => 'pieces.hash.on_completion', 'prm' => 0 ],
'get_connection_leech'		=> [ 'name' => 'protocol.connection.leech', 'prm' => 0 ],
'get_connection_seed'		=> [ 'name' => 'protocol.connection.seed', 'prm' => 0 ],
'get_dht_port'			=> [ 'name' => 'dht.port', 'prm' => 0 ],
'get_dht_throttle'		=> [ 'name' => 'dht.throttle.name', 'prm' => 0 ],
'get_directory'			=> [ 'name' => 'directory.default', 'prm' => 0 ],
'get_down_rate'			=> [ 'name' => 'throttle.global_down.rate', 'prm' => 0 ],
'get_down_total'		=> [ 'name' => 'throttle.global_down.total', 'prm' => 0 ],
'get_download_rate'		=> [ 'name' => 'throttle.global_down.max_rate', 'prm' => 0 ],
'get_http_cacert'		=> [ 'name' => 'network.http.cacert', 'prm' => 0 ],
'get_http_capath'		=> [ 'name' => 'network.http.capath', 'prm' => 0 ],
'get_http_proxy'		=> [ 'name' => 'network.http.proxy_address', 'prm' => 0 ],
'get_ip'			=> [ 'name' => 'network.local_address', 'prm' => 0 ],
'get_max_downloads_div'		=> [ 'name' => 'throttle.max_downloads.div', 'prm' => 0 ],
'get_max_downloads_global'	=> [ 'name' => 'throttle.max_downloads.global', 'prm' => 0 ],
'get_max_file_size'		=> [ 'name' => 'system.file.max_size', 'prm' => 0 ],
'get_max_memory_usage'		=> [ 'name' => 'pieces.memory.max', 'prm' => 0 ],
'get_max_open_files'		=> [ 'name' => 'system.sockets.files.max_alloc', 'prm' => 0 ],
'get_max_open_http'		=> [ 'name' => 'system.sockets.http.max_alloc', 'prm' => 0 ],
'get_max_open_sockets'		=> [ 'name' => 'system.sockets.max_size', 'prm' => 0 ],
'get_max_peers'			=> [ 'name' => 'throttle.max_peers.normal', 'prm' => 0 ],
'get_max_peers_seed'		=> [ 'name' => 'throttle.max_peers.seed', 'prm' => 0 ],
'get_max_uploads'		=> [ 'name' => 'throttle.max_uploads', 'prm' => 0 ],
'get_max_uploads_div'		=> [ 'name' => 'throttle.max_uploads.div', 'prm' => 0 ],
'get_max_uploads_global'	=> [ 'name' => 'throttle.max_uploads.global', 'prm' => 0 ],
'get_memory_usage'		=> [ 'name' => 'pieces.memory.current', 'prm' => 0 ],
'get_min_peers'			=> [ 'name' => 'throttle.min_peers.normal', 'prm' => 0 ],
'get_min_peers_seed'		=> [ 'name' => 'throttle.min_peers.seed', 'prm' => 0 ],
'get_name'			=> [ 'name' => 'session.name', 'prm' => 0 ],
'get_peer_exchange'		=> [ 'name' => 'protocol.pex', 'prm' => 0 ],
'get_port_open'			=> [ 'name' => 'network.port_open', 'prm' => 0 ],
'get_port_random'		=> [ 'name' => 'network.port_random', 'prm' => 0 ],
'get_port_range'		=> [ 'name' => 'network.port_range', 'prm' => 0 ],
'get_preload_min_size'		=> [ 'name' => 'pieces.preload.min_size', 'prm' => 0 ],
'get_preload_required_rate'	=> [ 'name' => 'pieces.preload.min_rate', 'prm' => 0 ],
'get_preload_type'		=> [ 'name' => 'pieces.preload.type', 'prm' => 0 ],
'get_proxy_address'		=> [ 'name' => 'network.proxy_address', 'prm' => 0 ],
'get_receive_buffer_size'	=> [ 'name' => 'network.receive_buffer.size', 'prm' => 0 ],
'get_safe_sync'			=> [ 'name' => 'pieces.sync.always_safe', 'prm' => 0 ],
'get_scgi_dont_route'		=> [ 'name' => 'network.scgi.dont_route', 'prm' => 0 ],
'get_send_buffer_size'		=> [ 'name' => 'network.send_buffer.size', 'prm' => 0 ],
'get_session'			=> [ 'name' => 'session.path', 'prm' => 0 ],
'get_session_lock'		=> [ 'name' => 'session.use_lock', 'prm' => 0 ],
'get_session_on_completion'	=> [ 'name' => 'session.on_completion', 'prm' => 0 ],
'get_split_file_size'		=> [ 'name' => 'system.file.split_size', 'prm' => 0 ],
'get_split_suffix'		=> [ 'name' => 'system.file.split_suffix', 'prm' => 0 ],
'get_stats_not_preloaded'	=> [ 'name' => 'pieces.stats_not_preloaded', 'prm' => 0 ],
'get_stats_preloaded'		=> [ 'name' => 'pieces.stats_preloaded', 'prm' => 0 ],
'get_throttle_down_max'		=> [ 'name' => 'throttle.down.max', 'prm' => 0 ],
'get_throttle_down_rate'	=> [ 'name' => 'throttle.down.rate', 'prm' => 0 ],
'get_throttle_up_max'		=> [ 'name' => 'throttle.up.max', 'prm' => 1 ],
'get_throttle_up_rate'		=> [ 'name' => 'throttle.up.rate', 'prm' => 1 ],
'get_timeout_safe_sync'		=> [ 'name' => 'pieces.sync.timeout_safe', 'prm' => 0 ],
'get_timeout_sync'		=> [ 'name' => 'pieces.sync.timeout', 'prm' => 0 ],
'get_tracker_numwant'		=> [ 'name' => 'trackers.numwant', 'prm' => 0 ],
'get_up_rate'			=> [ 'name' => 'throttle.global_up.rate', 'prm' => 0 ],
'get_up_total'			=> [ 'name' => 'throttle.global_up.total', 'prm' => 0 ],
'get_upload_rate'		=> [ 'name' => 'throttle.global_up.max_rate', 'prm' => 0 ],
'get_use_udp_trackers'		=> [ 'name' => 'trackers.use_udp', 'prm' => 0 ],
'get_xmlrpc_size_limit'		=> [ 'name' => 'network.xmlrpc.size_limit', 'prm' => 0 ],
'http_cacert'			=> [ 'name' => 'network.http.cacert', 'prm' => 0 ],
'http_capath'			=> [ 'name' => 'network.http.capath', 'prm' => 0 ],
'http_proxy'			=> [ 'name' => 'network.http.proxy_address', 'prm' => 0 ],
'load_raw'			=> [ 'name' => 'load.raw', 'prm' => 1 ],
'load_raw_start'		=> [ 'name' => 'load.raw_start', 'prm' => 1 ],
'load_raw_verbose'		=> [ 'name' => 'load.raw_verbose', 'prm' => 1 ],
'load_start'			=> [ 'name' => 'load.start', 'prm' => 1 ],
'load_start_verbose'		=> [ 'name' => 'load.start_verbose', 'prm' => 1 ],
'load_verbose'			=> [ 'name' => 'load.verbose', 'prm' => 1 ],
'p.get_address'			=> [ 'name' => 'p.address', 'prm' => 0 ],
'p.get_client_version'		=> [ 'name' => 'p.client_version', 'prm' => 0 ],
'p.get_completed_percent'	=> [ 'name' => 'p.completed_percent', 'prm' => 0 ],
'p.get_down_rate'		=> [ 'name' => 'p.down_rate', 'prm' => 0 ],
'p.get_down_total'		=> [ 'name' => 'p.down_total', 'prm' => 0 ],
'p.get_id'			=> [ 'name' => 'p.id', 'prm' => 0 ],
'p.get_id_html'			=> [ 'name' => 'p.id_html', 'prm' => 0 ],
'p.get_options_str'		=> [ 'name' => 'p.options_str', 'prm' => 0 ],
'p.get_peer_rate'		=> [ 'name' => 'p.peer_rate', 'prm' => 0 ],
'p.get_peer_total'		=> [ 'name' => 'p.peer_total', 'prm' => 0 ],
'p.get_port'			=> [ 'name' => 'p.port', 'prm' => 0 ],
'p.get_up_rate'			=> [ 'name' => 'p.up_rate', 'prm' => 0 ],
'p.get_up_total'		=> [ 'name' => 'p.up_total', 'prm' => 0 ],
'peer_exchange'			=> [ 'name' => 'protocol.pex.set', 'prm' => 1 ],
'port_open'			=> [ 'name' => 'network.port_open', 'prm' => 0 ],
'session_save'			=> [ 'name' => 'session.save', 'prm' => 0 ],
'set_bind'			=> [ 'name' => 'network.bind_address.set', 'prm' => 1 ],
'set_check_hash'		=> [ 'name' => 'pieces.hash.on_completion.set', 'prm' => 1 ],
'set_connection_leech'		=> [ 'name' => 'protocol.connection.leech.set', 'prm' => 1 ],
'set_connection_seed'		=> [ 'name' => 'protocol.connection.seed.set', 'prm' => 1 ],
'set_dht_port'			=> [ 'name' => 'dht.port.set', 'prm' => 1 ],
'set_dht_throttle'		=> [ 'name' => 'dht.throttle.name.set', 'prm' => 1 ],
'set_directory'			=> [ 'name' => 'directory.default.set', 'prm' => 1 ],
'set_download_rate'		=> [ 'name' => 'throttle.global_down.max_rate.set', 'prm' => 1 ],
'set_http_cacert'		=> [ 'name' => 'network.http.cacert.set', 'prm' => 1 ],
'set_http_capath'		=> [ 'name' => 'network.http.capath.set', 'prm' => 1 ],
'set_http_proxy'		=> [ 'name' => 'network.http.proxy_address.set', 'prm' => 1 ],
'set_ip'			=> [ 'name' => 'network.local_address.set', 'prm' => 1 ],
'set_max_downloads_div'		=> [ 'name' => 'throttle.max_downloads.div.set', 'prm' => 1 ],
'set_max_downloads_global'	=> [ 'name' => 'throttle.max_downloads.global.set', 'prm' => 1 ],
'set_max_file_size'		=> [ 'name' => 'system.file.max_size.set', 'prm' => 1 ],
'set_max_memory_usage'		=> [ 'name' => 'pieces.memory.max.set', 'prm' => 1 ],
'set_max_open_files'		=> [ 'name' => 'system.sockets.files.max_alloc.set', 'prm' => 1 ],
'set_max_open_http'		=> [ 'name' => 'system.sockets.http.max_alloc.set', 'prm' => 1 ],
'set_max_peers'			=> [ 'name' => 'throttle.max_peers.normal.set', 'prm' => 1 ],
'set_max_peers_seed'		=> [ 'name' => 'throttle.max_peers.seed.set', 'prm' => 1 ],
'set_max_uploads'		=> [ 'name' => 'throttle.max_uploads.set', 'prm' => 1 ],
'set_max_uploads_div'		=> [ 'name' => 'throttle.max_uploads.div.set', 'prm' => 1 ],
'set_max_uploads_global'	=> [ 'name' => 'throttle.max_uploads.global.set', 'prm' => 1 ],
'set_min_peers'			=> [ 'name' => 'throttle.min_peers.normal.set', 'prm' => 1 ],
'set_min_peers_seed'		=> [ 'name' => 'throttle.min_peers.seed.set', 'prm' => 1 ],
'set_name'			=> [ 'name' => 'session.name.set', 'prm' => 1 ],
'set_peer_exchange'		=> [ 'name' => 'protocol.pex.set', 'prm' => 1 ],
'set_port_open'			=> [ 'name' => 'network.port_open.set', 'prm' => 1 ],
'set_port_random'		=> [ 'name' => 'network.port_random.set', 'prm' => 1 ],
'set_port_range'		=> [ 'name' => 'network.port_range.set', 'prm' => 1 ],
'set_preload_min_size'		=> [ 'name' => 'pieces.preload.min_size.set', 'prm' => 1 ],
'set_preload_required_rate'	=> [ 'name' => 'pieces.preload.min_rate.set', 'prm' => 1 ],
'set_preload_type'		=> [ 'name' => 'pieces.preload.type.set', 'prm' => 1 ],
'set_proxy_address'		=> [ 'name' => 'network.proxy_address.set', 'prm' => 1 ],
'set_receive_buffer_size'	=> [ 'name' => 'network.receive_buffer.size.set', 'prm' => 1 ],
'set_safe_sync'			=> [ 'name' => 'pieces.sync.always_safe.set', 'prm' => 1 ],
'set_scgi_dont_route'		=> [ 'name' => 'network.scgi.dont_route.set', 'prm' => 1 ],
'set_send_buffer_size'		=> [ 'name' => 'network.send_buffer.size.set', 'prm' => 1 ],
'set_session'			=> [ 'name' => 'session.path.set', 'prm' => 1 ],
'set_session_lock'		=> [ 'name' => 'session.use_lock.set', 'prm' => 1 ],
'set_session_on_completion'	=> [ 'name' => 'session.on_completion.set', 'prm' => 1 ],
'set_split_file_size'		=> [ 'name' => 'system.file.split_size.set', 'prm' => 1 ],
'set_split_suffix'		=> [ 'name' => 'system.file.split_suffix.set', 'prm' => 1 ],
'set_timeout_safe_sync'		=> [ 'name' => 'pieces.sync.timeout_safe.set', 'prm' => 1 ],
'set_timeout_sync'		=> [ 'name' => 'pieces.sync.timeout.set', 'prm' => 1 ],
'set_tracker_numwant'		=> [ 'name' => 'trackers.numwant.set', 'prm' => 1 ],
'set_upload_rate'		=> [ 'name' => 'throttle.global_up.max_rate.set', 'prm' => 1 ],
'set_use_udp_trackers'		=> [ 'name' => 'trackers.use_udp.set', 'prm' => 1 ],
'set_xmlrpc_dialect'		=> [ 'name' => 'network.xmlrpc.dialect.set', 'prm' => 1 ],
'set_xmlrpc_size_limit'		=> [ 'name' => 'network.xmlrpc.size_limit.set', 'prm' => 1 ],
'schedule'			=> [ 'name' => 'schedule', 'prm' => 1 ],
'schedule_remove'		=> [ 'name' => 'schedule.remove', 'prm' => 1 ],
'system.file_allocate'		=> [ 'name' => 'system.file.allocate', 'prm' => 0 ],
'system.file_allocate.set'	=> [ 'name' => 'system.file.allocate.set', 'prm' => 1 ],
'system.method.erase'		=> [ 'name' => 'method.erase', 'prm' => 1 ],
'system.method.get'		=> [ 'name' => 'method.get', 'prm' => 1 ],
'system.method.has_key'		=> [ 'name' => 'method.has_key', 'prm' => 1 ],
'system.method.insert'		=> [ 'name' => 'method.insert', 'prm' => 1 ],
'system.method.list_keys'	=> [ 'name' => 'method.list_keys', 'prm' => 1 ],
'system.method.set'		=> [ 'name' => 'method.set', 'prm' => 1 ],
'system.method.set_key'		=> [ 'name' => 'method.set_key', 'prm' => 1 ],
't.get_group'			=> [ 'name' => 't.group', 'prm' => 0 ],
't.get_id'			=> [ 'name' => 't.id', 'prm' => 0 ],
't.get_min_interval'		=> [ 'name' => 't.min_interval', 'prm' => 0 ],
't.get_normal_interval'		=> [ 'name' => 't.normal_interval', 'prm' => 0 ],
't.get_scrape_complete'		=> [ 'name' => 't.scrape_complete', 'prm' => 0 ],
't.get_scrape_downloaded'	=> [ 'name' => 't.scrape_downloaded', 'prm' => 0 ],
't.get_scrape_incomplete'	=> [ 'name' => 't.scrape_incomplete', 'prm' => 0 ],
't.get_scrape_time_last'	=> [ 'name' => 't.scrape_time_last', 'prm' => 0 ],
't.get_type'			=> [ 'name' => 't.type', 'prm' => 0 ],
't.get_url'			=> [ 'name' => 't.url', 'prm' => 0 ],
't.set_enabled'			=> [ 'name' => 't.is_enabled.set', 'prm' => 0 ],
'throttle_down'			=> [ 'name' => 'throttle.down', 'prm' => 1 ],
'throttle_ip'			=> [ 'name' => 'throttle.ip', 'prm' => 1 ],
'throttle_up'			=> [ 'name' => 'throttle.up', 'prm' => 1 ],
'tracker_numwant'		=> [ 'name' => 'trackers.numwant', 'prm' => 0 ],
'use_udp_trackers'		=> [ 'name' => 'trackers.use_udp.set', 'prm' => 1 ],
'view_add'			=> [ 'name' => 'view.add', 'prm' => 1 ],
'view_filter'			=> [ 'name' => 'view.filter', 'prm' => 1 ],
'view_filter_on'		=> [ 'name' => 'view.filter_on', 'prm' => 1 ],
'view_list'			=> [ 'name' => 'view.list', 'prm' => 0 ],
'view_set'			=> [ 'name' => 'view.set', 'prm' => 1 ],
'view_sort'			=> [ 'name' => 'view.sort', 'prm' => 1 ],
'view_sort_current'		=> [ 'name' => 'view.sort_current', 'prm' => 1 ],
'view_sort_new'			=> [ 'name' => 'view.sort_new', 'prm' => 1 ],
'xmlrpc_dialect'		=> [ 'name' => 'network.xmlrpc.dialect.set', 'prm' => 1 ],
'xmlrpc_size_limit'		=> [ 'name' => 'network.xmlrpc.size_limit.set', 'prm' => 1 ],
'delete_link'			=> [ 'name' => 'd.delete_link', 'prm' => 0 ],
'delete_tied'			=> [ 'name' => 'd.delete_tied', 'prm' => 0 ],
'dht_add_node'			=> [ 'name' => 'dht.add_node', 'prm' => 1 ],
'dht_statistics'		=> [ 'name' => 'dht.statistics', 'prm' => 0 ],
'load'				=> [ 'name' => 'load.normal', 'prm' => 1 ],
'dht'				=> [ 'name' => 'dht.mode.set', 'prm' => 1 ],
'throttle.max_uploads.div'	=> [ 'name' => 'throttle.max_uploads.div._val', 'prm' => 1 ],
'throttle.max_uploads.global'	=> [ 'name' => 'throttle.max_uploads.global._val', 'prm' => 1 ],
'throttle.max_downloads.div'	=> [ 'name' => 'throttle.max_downloads.div._val', 'prm' => 1 ],
'throttle.max_downloads.global'	=> [ 'name' => 'throttle.max_downloads.global._val', 'prm' => 1 ],
'ratio.enable'			=> [ 'name' => 'group.seeding.ratio.enable', 'prm' => 1 ],
'ratio.disable'			=> [ 'name' => 'group.seeding.ratio.disable', 'prm' => 1 ],
'ratio.min'			=> [ 'name' => 'group.seeding.ratio.min', 'prm' => 0 ],
'ratio.max'			=> [ 'name' => 'group.seeding.ratio.max', 'prm' => 0 ],
'ratio.upload'			=> [ 'name' => 'group.seeding.ratio.upload', 'prm' => 0 ],
'ratio.min.set'			=> [ 'name' => 'group.seeding.ratio.min.set', 'prm' => 1 ],
'ratio.max.set'			=> [ 'name' => 'group.seeding.ratio.max.set', 'prm' => 1 ],
'ratio.upload.set'		=> [ 'name' => 'group.seeding.ratio.upload.set', 'prm' => 1 ],
'connection_leech'		=> [ 'name' => 'protocol.connection.leech.set', 'prm' => 1 ],
'connection_seed'		=> [ 'name' => 'protocol.connection.seed.set', 'prm' => 1 ],
];

			$this->apiVersion = 0;
			if($this->iVersion>=0x901)
			{
				$req = new rXMLRPCRequest( new rXMLRPCCommand("system.api_version") );
				$req->important = false;
				if($req->success())
					$this->apiVersion = $req->val[0];
			}

			$req = new rXMLRPCRequest(new rXMLRPCCommand(
				"convert.kb",
				array('',floatval(1024))
			));
			if($req->run())
			{
				if(!$req->fault)
					$this->badXMLRPCVersion = false;
				$req = new rXMLRPCRequest( array(
					new rXMLRPCCommand("get_directory"),
					new rXMLRPCCommand("get_session"),
					new rXMLRPCCommand("system.library_version"),
					new rXMLRPCCommand("set_xmlrpc_size_limit",67108863),
					new rXMLRPCCommand("get_name"),
					new rXMLRPCCommand("get_port_range"),
					new rXMLRPCCommand("get_bind"),
					new rXMLRPCCommand("get_ip"),
					) );
				if($req->success())
				{
					$this->directory = $req->val[0];
  		        	        $this->session = $req->val[1];
					$this->libVersion = $req->val[2];
					$this->server = $req->val[4];
					$this->portRange = $req->val[5];
					$this->port = intval($this->portRange);
					$this->bind = $req->val[6];
					$this->ip = $req->val[7];

					if($this->iVersion>=0x809)
					{
						$req = new rXMLRPCRequest( new rXMLRPCCommand("network.listen.port") );
						$req->important = false;
						if($req->success())
							$this->port = intval($req->val[0]);
					}

					if(User::isLocalMode())
					{
	                                        if(!empty($this->session))
	                                        {
							$this->started = @filemtime($this->session.'/rtorrent.lock');
							if($this->started===false)
								$this->started = 0;
						}
						$id = Utility::getExternal('id');
						$req = new rXMLRPCRequest(
        						new rXMLRPCCommand("execute_capture",array("sh","-c",$id." -u ; ".$id." -G ; echo ~ ")));
						if($req->run() && !$req->fault && (($line=explode("\n",$req->val[0]))!==false) && (count($line)>2))
						{
							$this->uid = intval(trim($line[0]));
							$this->gid = explode(' ',trim($line[1]));
							$this->home = trim($line[2]);
							if(!empty($this->directory) &&
								($this->directory[0]=='~'))
								$this->directory = $this->home.substr($this->directory,1);	
						}
						else
							$this->idNotFound = true;
					}
					$this->store();
				}
			}
		}
	}
	public function getCommand($cmd)
	{
	        $add = '';
		$len = strlen($cmd);
		if($len && ($cmd[$len-1]=='='))
		{
			$cmd = substr($cmd,0,-1);
			$add = '=';
		}
		return(array_key_exists($cmd,$this->aliases) ? $this->aliases[$cmd]["name"].$add : $cmd.$add);		
	}
	public function getRatioGroupCommand($ratio,$cmd,$args)
	{
		return( new rXMLRPCCommand( "group.".$ratio.".".$cmd, $args ) );
	}
	public function getEventCommand($cmd1,$cmd2,$args)
	{
		if($this->iVersion<0x804)
			$cmd = new rXMLRPCCommand($cmd1);
		else
			$cmd = new rXMLRPCCommand('system.method.set_key','event.download.'.$cmd2);
		$cmd->addParameters($args);
		return($cmd);
	}
	public function getOnInsertCommand($args)
	{
		return($this->getEventCommand('on_insert','inserted_new',$args));
	}
	public function getOnEraseCommand($args)
	{
		return($this->getEventCommand('on_erase','erased',$args));
	}
	public function getOnFinishedCommand($args)
	{
	        return($this->getEventCommand('on_finished','finished',$args));
	}
	public function getOnResumedCommand($args)
	{
	        return($this->getEventCommand('on_start','resumed',$args));
	}
	public function getOnHashdoneCommand($args)
	{
        	return($this->getEventCommand('on_hash_done','hash_done',$args));
	}
	public function getAbsScheduleCommand($name,$interval,$cmd)	// $interval in seconds
	{
		global $schedule_rand;
		if(!isset($schedule_rand))
			$schedule_rand = 10;
		$startAt = $interval+rand(0,$schedule_rand);
		return( new rXMLRPCCommand("schedule", array( $name.User::getUser(), $startAt."", $interval."", $cmd )) );
	}
	public function getScheduleCommand($name,$interval,$cmd,&$startAt = null)	// $interval in minutes
	{
		global $schedule_rand;
		if(!isset($schedule_rand))
			$schedule_rand = 10;
		$tm = getdate();
		$startAt = mktime($tm["hours"],
			((int)($tm["minutes"]/$interval))*$interval+$interval,
			0,$tm["mon"],$tm["mday"],$tm["year"])-$tm[0]+rand(0,$schedule_rand);
		if($startAt<0)
			$startAt = 0;
		$interval = $interval*60;
		return( new rXMLRPCCommand("schedule", array( $name.User::getUser(), $startAt."", $interval."", $cmd )) );
	}
	public function getRemoveScheduleCommand($name)
	{
		return(	new rXMLRPCCommand("schedule_remove", $name.User::getUser()) );	
	}
	public function correctDirectory(&$dir,$resolve_links = false)
	{
		global $topDirectory;
		if(strlen($dir) && ($dir[0]=='~'))
			$dir = $this->home.substr($dir,1);
		$dir = FileUtil::fullpath($dir,$this->directory);
		if($resolve_links)
		{
			$path = realpath($dir);
			if(!$path)
				$dir = FileUtil::addslash(realpath(dirname($dir))).basename($dir);
			else
				$dir = $path;	
		}
		return(strpos(FileUtil::addslash($dir),$topDirectory)===0);
	}
	public function patchDeprecatedCommand( $cmd, $name )
	{
		if((array_key_exists($name,$this->aliases) && $this->aliases[$name]["prm"]) || 
			(($this->iVersion>=0x904) && (strpos($cmd->command,"group2.")===0)))
			$cmd->addParameter("");
	}
	public function maxContentSize()
	{
		return 2 << (20 + 3*($this->apiVersion>=11));
	}
	public function patchDeprecatedRequest($commands)
	{
		if($this->iVersion>=0x904)
		{
			foreach($commands as $cmd)
			{
				$prefix = '';
				if(strpos($cmd->command, 't.') === 0)
					$prefix = ':t';
				else
				if(strpos($cmd->command, 'p.') === 0)
					$prefix = ':p';
				else
				if(strpos($cmd->command, 'f.') === 0)
					$prefix = ':f';
				if(!empty($prefix) && 
					(count($cmd->params)>1) && 
					(substr($cmd->command, -10) !== '.multicall') &&
					(strpos($cmd->params[0]->value, ':') === false) )
				{
					$cmd->params[0]->value = $cmd->params[0]->value.$prefix.$cmd->params[1]->value;
					array_splice( $cmd->params, 1, 1 );
				}
			}
		}
	}
}
