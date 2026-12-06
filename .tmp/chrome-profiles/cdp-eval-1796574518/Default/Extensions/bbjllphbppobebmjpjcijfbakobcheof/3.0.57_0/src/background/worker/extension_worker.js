 


var message_queue = [];
var protectedSites = [];
var isListening = false;
var customizedEvents = { onBackendResolution: null }; 
var defaultHeaders = {HTTP_X:"", HTTPS_X:"", HTTPS_EXT:"", HTTPS_EXT_V2:"", HTTPS_SIGNED:""};
var isChromium = !!navigator.userAgentData && navigator.userAgentData.brands.some(data => data.brand == 'Chromium');
var recoveryAttemptsMade = 0;
var headersRequestMade = 0;
let dynamicRuleId = 1; 
let protectedSitesCompleted = false;

const rapportHeaderTabID = "999998";
const rapportExtHeaderTabID = "999999";
const rapportSignedHeaderTabID = "999911";
const rapportHeaderURL = "http://trusteer.com/";
const rapportExtHeaderURL = "https://trusteer.com/";
const rapportSignedHeaderURL = "https://www.splash-screen.net/";
const rapportSignedURL = "splash-screen.net";


var isVerbose = false;
function ENV_E(message) { debugLog("ERROR! " + message)}
function ENV_W(message) { debugLog("WARNING! " + message)}
function ENV_I(message) { debugLog(message)}
function ENV_V(message) { if (isVerbose) debugLog(message)}

class HeartbeatManager 
{
  constructor() 
  {
    this.heartbeatTimeout = 1000; 
this.heartbeatTimeoutId = null;
    this.isConnected = false;
    this.isRunning = false;
    this.isChecking = false}

  async check() 
  {
    if (!this.isRunning || this.isChecking) 
      return;                     
this.isChecking = true;       
await new Promise(resolve => setTimeout(resolve, this.heartbeatTimeout)); 
this.isConnected = false;

    this.clearHeartbeatTimeout(); 
tabs_update_all();            
this.heartbeatTimeoutId = setTimeout(() => {
      if (!this.isConnected) {
        ENV_I('Attempting to restore connection...');
        onBackendDisconnect()}
      this.isChecking = false}, this.heartbeatTimeout)}

  heartbeat() 
  {
    this.isConnected = true}

  start() 
  {
    this.isRunning = true}

  stop() {
    if (!this.isRunning) 
      return;                     
this.isRunning = false;
    this.clearHeartbeatTimeout(); 
this.isChecking = false}

  clearHeartbeatTimeout() 
  {
    if (this.heartbeatTimeoutId) {
      clearTimeout(this.heartbeatTimeoutId);
      this.heartbeatTimeoutId = null}
  }
}

var heartbeat_manager = new HeartbeatManager();

function is_undefined_declarative_net_request()
{
  if (typeof chrome == 'undefined' || typeof chrome.declarativeNetRequest == 'undefined')
    return true;
  return false}

function is_feature_enabled(feature) 
{
  try {
    return conf['features'][feature]['enabled']} catch (e) {
    return false}
}

function is_worker_ready() 
{
  
if (defaultHeaders.HTTP_X.length != 0 &&
      defaultHeaders.HTTPS_X.length != 0 && 
      defaultHeaders.HTTPS_EXT.length != 0 && 
      defaultHeaders.HTTPS_EXT_V2.length != 0 && 
      defaultHeaders.HTTPS_SIGNED.length != 0 &&
      protectedSitesCompleted)
    return true;
   
   return false}






function IsBancoSabadellWebSite(url)
{
  return url.includes("bancosabadell.mx")}


function parseHeaders(headers, keys) 
{
  const results = {};
  let currentIndex = 0;

  for (const key of keys) {
    const start = headers.indexOf(key, currentIndex);
    if (start !== -1) {
      
let nextKeyStart = headers.length;
      for (const nextKey of keys) {
        if (nextKey !== key) {
          const index = headers.indexOf(nextKey, start + key.length);
          if (index !== -1 && index < nextKeyStart) {
            nextKeyStart = index}
        }
      }

      
results[key] = headers.substring(start, nextKeyStart).trim();
      currentIndex = nextKeyStart} else {
      results[key] = ''}
  }

  return results}

function initHeader(header, key, value) 
{
  if (header[key] === undefined || header[key] === null || header[key] === "") {
    header[key] = value;
    ENV_I(key + ": " + header[key])}
}

function is_worker_active()
{
  return backendIsConnected}

function is_prerendering(tab)
{
  


return (!chrome.runtime.lastError && typeof tab !== 'undefined' && tab && !tab.prerendered) ? false : true}

function send_native_message(message) 
{
  try {
    const commandId = message.commandId;
    ENV_V(`>> ${commandId}: ` + JSON.stringify(message, ["tabId", "url"]));

    
JSON.stringify(message, ["commandId", "window", "tabId", "url"]);
    if (backend)
      backend.postMessage(message)} 
  catch (ex) 
  {
    ENV_E("Failed to send native message, because of: <" + ex.message + "> stack: " + ex.stack)}
}

function parse_url(url)
{
  
if (url)
  {
    var matches = url.match(/:\/\/(.[^\/:]+)(:\d*)?(.[^\?]*)/);
    return matches}
  return ["","",""]}

function extract_secure(url) 
{
  return kHTTPS.test(url)}

function extract_port(url) 
{
  var port = url.port;
  var secure = kHTTPS.test(url.scheme);
  if (port < 1)
    port = secure ? 443 : 80;
  return port}


function extractProtocolAndHostname(url)
{
  
if (!url)
    return "";

  
const validUrlRegex =/^(https?:\/\/|chrome:\/\/|edge:\/\/)[^ "]+$/;

  if (!validUrlRegex.test(url))
  {
    ENV_W("Invalid URL: " + url);
    return ""}

  try {
    
const urlParts = new URL(url);

    
const protocol = urlParts.protocol;
    const host = urlParts.hostname;

    
const result = protocol + "//" + host;
    return result} catch (error) {
    
ENV_W("Failed to parse URL: " + url + ", Error: " + error);
    return ""}
}

function add_mandatory_fields(message, commandId, window, tabId, requestId, sendResponse)
{
  message.commandId = commandId;
  message.window = window;
  message.tabId = tabId;
  message.requestId = requestId;
  message.sendResponse = sendResponse}

function add_url_fields(message, url)
{
  var sec_conn = extract_secure(url);
  var res = parse_url(url);
  message.url = url;
  if (undefined == res || !res)
  {
    message.isSecured = true;
    message.urlPort = 443;
    message.urlPath = "";
    message.urlHost = url;
    return}
  message.isSecured = sec_conn;

  
var tmp;
  if (undefined != res[2] && res[2])
    tmp = res[2].substring(1);
  else if (sec_conn)
    tmp = 443;
  else 
    tmp = 80;

  message.url = url;
  message.urlPort = tmp;
  message.urlPath = res[3];
  message.urlHost = res[1];
  message.isSecured = sec_conn}


function onTabUpdated(tabId, changeInfo, tab)
{
  if (is_prerendering(tab))
    return;

  
ENV_V("onTabUpdated: " + JSON.stringify(tab, ["id", "windowId", "status", "url"]));

  if (tab.status === "complete")
  {
    var message = {};
    add_mandatory_fields(message, "tab_status_complete", 
              tab.windowId.toString(),
              tabId.toString(),
              "-1",
              false);
    send_native_message(message)}
  tab_get_icon(tabId, tab)
}

function onTabCreated(tab)
{
  var message = {};
  add_mandatory_fields(message, "tab_id_created",
            tab.windowId.toString(),
            tab.id.toString(),
            "-1",
            false);
  send_native_message(message)}

function onTabActivated(tab)
{
  var tabId = (typeof tab.tabId == 'undefined') ? tab.id : tab.tabId;

  var message = {};
  add_mandatory_fields(message, "focus_changed",
            tab.windowId.toString(),
            tabId.toString(),
            "-1",
            false);
  send_native_message(message);

  chrome.tabs.get(tabId, function(current_tab) {
    if (is_prerendering(current_tab))
      return;
    tab_get_icon(tabId, current_tab)})}

function onTabRemoved(tabId, detachInfo)
{
  if (detachInfo.isWindowClosing == true)
  {
    var message = {};
    add_mandatory_fields(message, "window_closing",
              detachInfo.windowId.toString(),
              "0",
              "-1",
              false);
    send_native_message(message)}
}

function onWebNavigation(details) 
{
  if (details.tabId == -1)
    return;

  
const fieldsToInclude = ["", "requestId", "tabId", "url"];
  const replacer = (key, value) => fieldsToInclude.includes(key) ? (key === 'url' ? extractProtocolAndHostname(value) : value) : undefined;

  ENV_I("onWebNavigation: " + JSON.stringify(details, replacer, 0));

  



if (rapportServiceStatus == rapportServiceStatusEnum.STARTED) 
  {
    process_blacklisted_rule(details)}

  var message = {};

  chrome.windows.getLastFocused({populate:false}, function(windowsInfo) {
    chrome.tabs.get(details.tabId, function(current_tab) {
      if (is_prerendering(current_tab))
        return;
      add_mandatory_fields(message, "tab_location_changed",
                windowsInfo.id.toString(),
                details.tabId.toString(),
                details.requestId.toString(),
                false);
      add_url_fields(message, details.url);
      send_native_message(message);
      tab_get_icon(details.tabId, current_tab)})});
    
  heartbeat_manager.check()}

function onWebNavigationCompleted(details) 
{
  if (is_feature_enabled("logo_detection")) 
  {
    
var tab_id = parseInt(details.tabId, 10);
    chrome.tabs.get(tab_id, tab_capture_image)}
}

function onDomDocumentLoaded(details) 
{
  if (details.frameId != 0)
    return;

  var message = {};
  chrome.tabs.get(details.tabId, function(current_tab) {
    if (is_prerendering(current_tab))
      return;
    add_mandatory_fields(message, "dom_loaded",
              current_tab.windowId.toString(),
              details.tabId.toString(),
              "-1",
              false);
    add_url_fields(message, details.url);
    message.frames = (details.responseHeaders) ? details.responseHeaders.length : 0;
    message.requestResult = details.statusCode;
    send_native_message(message)})}

function onRuntimeMessage(event, sender, sendResponse)
{
  if (event.origin !== "user_event_interface" && event.origin !== "i18n")
    ENV_I("onRuntimeMessage: " + JSON.stringify(event));

  

if (!RapportExtManagment.trustedMessageSenders.includes(sender.id)) 
  {
    ENV_W("Untrusted runtime event from " + sender.id);
    return}

  var message = {};
  message.requestId = "-1";
  message.sendResponse = false;

  switch (event.origin)
  {
    case "rtm":
      switch (event.type)
      {
        case "rtmButton":
          chrome.tabs.query({}, function(tabs) {
            for (i = 0 ;i < tabs.length;i++)
            {
              if (!tabs[i].active)  
                continue;

              if (event.content.buttonName == "console")
                message.commandId = "show_monitor";
else if (event.content.buttonName == "protect site!")
                message.commandId = "user_protect";
message.window = tabs[i].windowId.toString();
              message.tabId = tabs[i].id.toString();
              send_native_message(message);
              break}
          }); 
          break;

        case "rtmOpened":
          message.commandId = "ux_telemetry";
          send_native_message(message);
          break;
          
        default:
          ENV_W("Unknown runtime event type " + event.type);
          break}
      break;

    case "content":
      var tabId = sender.tab.id;

      add_mandatory_fields(message, "element_focus_changed",
                "-1",
                tabId.toString(),
                "-1",
                false);
      message.type = event.type;
      message.target_type = event.target_type;
      message.name = event.name;
      message.sourceId = event.source_id;
      chrome.tabs.get(tabId, function(current_tab) {
        if (is_prerendering(current_tab))
          return;
        message.window = current_tab.windowId.toString();
        send_native_message(message)});
      break;

    case "user_event_interface":
    case "i18n":
      break; 
default:
      ENV_W("Unknown runtime event " + event.origin);
      break}
}

function onSaveDocumentCompleted(details)
{
  var lastError = chrome.runtime.lastError;
  if (lastError || !details || details == undefined)
  {
    if (this.sendCount < 10)
    {
      this.sendCount++;
      chrome.alarms.create("RapportExtension.onSaveDocumentCompleted", { delayInMinutes: 0.5 });
      chrome.alarms.onAlarm.addListener((alarm) => {
        if (alarm == "RapportExtension.onSaveDocumentCompleted")
        {
          ENV_I("onSaveDocumentCompleted: Retry after 30 seconds");
          chrome.tabs.sendMessage(this.tabId, this, onSaveDocumentCompleted.bind(this))}
      })}
    ENV_W("onSaveDocumentCompleted: " + lastError.message + " ("+ this.sendCount +") times");
    return}

  ENV_I("onSaveDocumentCompleted: tabId:" + details.tabId.toString());

  var message = {};
  add_mandatory_fields(message, "return_document",
            "-1",
            details.tabId.toString(),
            "-1",
            false);

  message.body = details.data;
  chrome.tabs.get(details.tabId, function(current_tab) {
    if (is_prerendering(current_tab))
      return;
    message.window = current_tab.windowId.toString();
    send_native_message(message)})}

function onProcessRequest(details)
{
  if (details.tabId < 0)
  {
    
if (IsBancoSabadellWebSite(details.url))
    {
      chrome.tabs.query({}, function(tabs)
      {
        for (let i = 0;i < tabs.length;i++)
        {
        if(tabs[i].url.includes(details.initiator))
        {
          details.tabId = tabs[i].id;
            onProcessRequestInternal(details);
          return}
			}
    })}
    return}

  
onProcessRequestInternal(details)}

function onProcessRequestInternal(details)
{
	
  var result;
  if (details.method == "POST")
  {
    var dataStr = '';
    if (!details.requestBody || (50*1024*1024 < details.requestBody.length))
    {
      

return}
    if (details.requestBody.formData)
    {
      var arr = details.requestBody.formData;
      for (var key in arr)
      {
        dataStr += key+"=";
        dataStr += encodeURIComponent(arr[key])+"&"}
      
      if (dataStr.length > 1)
        dataStr = dataStr.substring(0, dataStr.length-1)}
    else
    {
      if (details.requestBody && details.requestBody.raw && details.requestBody.raw.length > 0) {
        var uint8Array = new Uint8Array(details.requestBody.raw[0].bytes);
        var decoder = new TextDecoder("utf-8");
        dataStr = decoder.decode(uint8Array)}
      var ind = dataStr.indexOf("Content-Disposition:");
      if (ind >= 0)
      {
        var bound = dataStr.substr(0, ind-1);
        var data_block = dataStr.split(bound);
        for (var block in data_block)
        {
          var start = data_block[block].indexOf("name=\"data\"");
          if (-1 == start)
            continue;
          start = data_block[block].indexOf("{");
          stop = data_block[block].lastIndexOf("}");
          if (start >= 0 && stop > 0)
            dataStr = data_block[block].substr(start, stop+1);
          break}
      }
    }
    result = process_request_message(details, dataStr)}
  else if (details.method == "GET")
  {
    result = process_request_message(details, "")}
  return result}

function onBackendDisconnect()
{
  ENV_I("onBackendDisconnect: Disconnected from backend. backendWasConnected: " + backendWasConnected);

  if (backendIsConnected)
    backendIsConnected = false;

  if (customizedEvents.onBackendResolution)
    customizedEvents.onBackendResolution.send([false]);  

rapport_remove_listeners();

  
heartbeat_manager.stop();

  if (backendWasConnected)
  {
    
backend_disconnect();

    
if (recoveryAttemptsMade >= 10)
      return;

    recoveryAttemptsMade++;

    
backend_connect()}
}

function onBackendMessage(response)
{
  if (response && response.type != "get_protected_dom" && response.type != "get_rapport_headers")
  {
    const commandId = response.type;
    ENV_V(`<< ${commandId}: ` + JSON.stringify({ tabId: response.tabId, data: response.data }))}

  if (!backendIsConnected)
  {
    backendIsConnected = true;

    
if (customizedEvents.onBackendResolution)
      customizedEvents.onBackendResolution.send([true])}

  

if (workerInitializationStatus == workerInitializationStatusEnum.STARTED)
    workerInitializationStatus = workerInitializationStatusEnum.COMPLETED;

  if (response && response.type)
  {
    backendWasConnected = true;

    
heartbeat_manager.heartbeat();

    switch (response.type)
    {
      case "rapport_service_started":
        rapport_service_started();
        break;

      case "rapport_service_stopped":
        rapport_service_stopped();
        break;

      case "save_document":
        var message = {};
        message.text = "Rappor_doc";
        message.tabId = response.tabId;
        message.flags = response.flags;
        message.sendCount = 0;
        message.isDebug = !conf.is_release;
        chrome.tabs.sendMessage(response.tabId, message, onSaveDocumentCompleted.bind(message)); 
        break;

      case "get_conf":
        conf = response.data;
        configurationRecieved = true;
        ENV_I("Rapport Configuration: {\"ReleaseMode\":\"" + conf.is_release + "\", \"BrowserType\":\"" + browserType + "\", \"ChromiumBased\":\"" + isChromium + "\"}");
        break;

      case "set_rapport_icon":
      case "tab_selected":
        const { tabId, is_protected, is_indicate_protected } = process_update_message(response);
        tab_set_icon(response.type, tabId, is_protected, is_indicate_protected);
        break;

      case "get_rapport_headers":
        var headers = response.data.val;

        switch (response.tabId)
        {
          case rapportHeaderTabID:
          {
            const results = parseHeaders(headers, ['X-Trusteer-Rapport:']);
            initHeader(defaultHeaders, 'HTTP_X', results['X-Trusteer-Rapport:']);
            
            if (!defaultHeaders.HTTP_X) {
              ENV_W("The incomplete rapportHeaderTabID header was received. We are repeating the request to obtain the header.");
              setTimeout(() => {
                getDefaultHeaders(rapportHeaderTabID, rapportHeaderURL)}, 1000)}
            break}
          
          case rapportExtHeaderTabID:
          {
            const results = parseHeaders(headers, ['X-Trusteer-Rapport:', 'X-Trusteer-Rapport-Extra:']);
            initHeader(defaultHeaders, 'HTTPS_X', results['X-Trusteer-Rapport:']);
            initHeader(defaultHeaders, 'HTTPS_EXT', results['X-Trusteer-Rapport-Extra:']);

            if (!defaultHeaders.HTTPS_X || !defaultHeaders.HTTPS_EXT) {
              ENV_W("The incomplete rapportExtHeaderTabID header was received. We are repeating the request to obtain the header.");
              setTimeout(() => {
                getDefaultHeaders(rapportExtHeaderTabID, rapportExtHeaderURL)}, 1000)}
            break}
          
          case rapportSignedHeaderTabID:
          {
            const results = parseHeaders(headers, ['X-Trusteer-Rapport:', 'X-Trusteer-Rapport-Extra:', 'X-Trusteer-Rapport-Header-Signature:']);
            initHeader(defaultHeaders, 'HTTPS_X', results['X-Trusteer-Rapport:']);
            initHeader(defaultHeaders, 'HTTPS_EXT_V2', results['X-Trusteer-Rapport-Extra:']);
            initHeader(defaultHeaders, 'HTTPS_SIGNED', results['X-Trusteer-Rapport-Header-Signature:']);
            
            if (!defaultHeaders.HTTPS_X || !defaultHeaders.HTTPS_EXT_V2 || !defaultHeaders.HTTPS_SIGNED) {
              ENV_W("The incomplete rapportSignedHeaderTabID header was received. We are repeating the request to obtain the header.");
              setTimeout(() => {
                getDefaultHeaders(rapportSignedHeaderTabID, rapportSignedHeaderURL)}, 1000)}
            break}
        }
        if (is_worker_ready()) {
          add_all_dynamic_headers_rules();
          tabs_acquire_data()}
        break;

      case "get_protected_dom":
        protectedSites = protectedSites.concat(response.data.split(','));
        if (response.isLast)
          protectedSitesCompleted = true;
        if (is_worker_ready()) {
          add_all_dynamic_headers_rules();
          tabs_acquire_data()}
        break;

      case "get_blacklist":
        ENV_V("get_blacklist: " + JSON.stringify(response));
        break;

      case "is_url_blacklisted":
        var is_blacklisted = response.data.val.split(',')[0];
        if (is_blacklisted == "true")
        {
          var redirect_url = response.data.val.split(',')[1];
          if (redirect_url) {
            ENV_V("redirect_url: " + redirect_url);
            chrome.tabs.update(parseInt(response.tabId), {url:redirect_url})}}
        break;

      case "get_https_redirection":
        ENV_V("get_https_redirection: " + JSON.stringify(response));
        if (response.data.val != "")
          chrome.tabs.update(parseInt(response.tabId), {url:response.data.val});
        break;

      default:
        message_queue.push(response);
        break}
  }
  else
  {
    ENV_W("OnMessage unknown format: " + response)}
}


function process_update_message(response)
{
  var tabId = parseInt(response.tabId);

  var tooltip = "";
  var is_indicate_protected = "false";
  var is_protected = response.data.val.split(',')[0];
  if (is_protected != "false") {
      

is_indicate_protected = (response.data.indicate_protected != undefined && response.data.indicate_protected == "true") ? is_protected : "false"}
  return { tabId, is_protected, is_indicate_protected }}

function process_request_message(details, poststr)
{
  var message ={};
  add_mandatory_fields(message, "process_request",
            BrowserWindow,
            details.tabId.toString(),
            details.requestId.toString(),
            false);
  add_url_fields(message, details.url);
  message.body = poststr;
  message.bodyLen = poststr.length;
  message.verb = details.method;
  chrome.tabs.get(details.tabId, function(current_tab) {
    if (!is_prerendering(current_tab))
    {
      message.window = current_tab.windowId.toString();
      send_native_message(message)}
  })}

function tabs_acquire_data()
{
  if (rapportServiceStatus == rapportServiceStatusEnum.STOPPED)
    return;

  chrome.tabs.query({}, function (tabs) {
    for (i = 0 ;i < tabs.length;i ++)
    {
      var message = {};
      add_mandatory_fields(message, "restore_tab_data",
                tabs[i].windowId.toString(),
                tabs[i].id.toString(),
                "-1",
                false);
      add_url_fields(message, tabs[i].url);
      message.isActive = tabs[i].active;
      send_native_message(message)}
  })}

function tabs_update_all()
{
  chrome.tabs.query({}, function(tabs)
  {
    for (let i = 0;i < tabs.length;i++)
    {
      tab_get_icon(tabs[i].id, tabs[i])}
  })}

function tab_get_icon(tabId, tab)
{
  if (is_prerendering(tab))
    return;

  
if (rapportServiceStatus == rapportServiceStatusEnum.STOPPED || !isListening) 
  {
    tab_set_icon("", tabId, false, false);
    return}

  var message = {};
  
  if (tab.active == true)
  {
    if (IsBancoSabadellWebSite(tab.url))
    {
      



message.commandId = "tab_location_changed";
      add_url_fields(message, tab.url);
      response= false}
    else
    {
      message.commandId = "tab_selected"}
  }
  else
  {
    message.commandId = "background_tab_selected"}
  
  add_mandatory_fields(message, message.commandId,
                       tab.windowId.toString(),
                       tabId.toString(),
                       "-1",
            true);
  
  message.url = tab.url;
  send_native_message(message)}

function tab_set_icon(action, tabId, is_protected, is_indicate_protected)
{
  

chrome.tabs.query({}, function(tabs) {
    var tab_exist = false;
    for (i = 0 ;i < tabs.length;i++)
    {
      if (tabs[i].id == tabId)
      {
        tab_exist = true;
        var icon = {'48': "resources/icon-48-off.png"};
        var tooltip = "";
        var popup = "";

        if (rapportServiceStatus == rapportServiceStatusEnum.STARTED)
        {
          if (is_indicate_protected == "true")
          {
            icon = {'48': "resources/icon-48-on.png"};
            tooltip = conf.string_constants.protected.tooltip;
            popup = "resources/rtm/protected.html"}
          else
          {
            icon = {'48': "resources/icon-48-off.png"};
            tooltip = conf.string_constants.not_protected.tooltip;
            popup = "resources/rtm/unprotected.html"}
        }
        
        const jsonString = JSON.stringify({
          "tabId": tabId,
          "protected": is_protected,
          "is_indicate_protected": is_indicate_protected,
          "url": extractProtocolAndHostname(tabs[i].url)});

        ENV_I(action + ": " + jsonString);
        chrome.action.setIcon({tabId: tabId, path: icon});
        chrome.action.setPopup({tabId: tabId, popup: popup});
        chrome.action.setTitle({tabId: tabId, title: tooltip})}
    }
    if (!tab_exist)
      ENV_W("No tabId: " + tabId)})}

function tab_capture_image(tab)
{
  if (typeof tab === 'undefined')
    return;
  else if(chrome.runtime.lastError) {
    ENV_E(chrome.runtime.lastError.message);
    return}
  if (isChromium)
  {
    chrome.tabs.captureVisibleTab(tab.windowId, {"format":"jpeg"}, function(dataUrl) {
      process_logo_detection(dataUrl, tab)})}
  else
  {
    var capturing = browser.tabs.captureVisibleTab(tab.windowId, {"format":"jpeg"});
    capturing.then(function(dataUrl) {
      process_logo_detection(dataUrl, tab)})}
}

function process_logo_detection(dataUrl, tab) 
{
  var message = {};
  add_mandatory_fields(message, "tab_image_captured",
            tab.windowId.toString(),
            tab.id.toString(),
            "-1",
            false);
  message.url = tab.url;
  message.image_len = dataUrl.length;
  message.image_height = tab.height;
  message.image_width = tab.width;
  message.image_body = dataUrl;
  send_native_message(message)}

function getConfigurationFromBackend()
{
  if (rapportServiceStatus == rapportServiceStatusEnum.STOPPED)
    return;

  
protectedSitesCompleted = false;
  protectedSites = [];

  for (var key in defaultHeaders) {
    if (defaultHeaders.hasOwnProperty(key)) {
      defaultHeaders[key] = ""}
  }
  
  var message = {};
  add_mandatory_fields(message, "get_conf", 
BrowserWindow, 
            "1",
            "-1",
            true);

  chrome.tabs.query({active:true}, function(tabs) {
    if (tabs[0] && tabs[0].id) {
      message.tabId = tabs[0].id.toString();
      message.window = tabs[0].windowId.toString()}
  })
  send_native_message(message); 

  getDefaultHeaders(rapportHeaderTabID, rapportHeaderURL);
  getDefaultHeaders(rapportExtHeaderTabID, rapportExtHeaderURL);
  getDefaultHeaders(rapportSignedHeaderTabID, rapportSignedHeaderURL);

  
message.commandId = "get_protected_dom"; 
send_native_message(message)}

function getDefaultHeaders(tabId, url)
{
  if (rapportServiceStatus == rapportServiceStatusEnum.STOPPED)
    return;
  
  

if (headersRequestMade < 50)
  {
    headersRequestMade++;
    
    var message = {};
    add_mandatory_fields(message, "get_rapport_headers",
              BrowserWindow,
              tabId,
              tabId,
              true);
    message.url = url;
    add_url_fields(message, message.url);
    send_native_message(message)}
}

function handleCommand(command) 
{
  
if (command === "execute_page_action") {
    
var message = {};
    message.requestId = "-1";
    message.sendResponse = false;
    message.commandId = "show_monitor";
    send_native_message(message)}
}

function rapport_remove_listeners()
{
  if (!isListening)
    return;

  isListening = false;

  chrome.tabs.onUpdated.removeListener(onTabUpdated);
  chrome.tabs.onCreated.removeListener(onTabCreated);
  chrome.tabs.onActivated.removeListener(onTabActivated);
  chrome.tabs.onDetached.removeListener(onTabRemoved);
  chrome.tabs.onRemoved.removeListener(onTabRemoved);

  chrome.webNavigation.onCompleted.removeListener(onWebNavigationCompleted);
  chrome.webRequest.onBeforeRequest.removeListener(onWebNavigation);
  chrome.webRequest.onBeforeRequest.removeListener(onProcessRequest);
  chrome.webNavigation.onDOMContentLoaded.removeListener(onDomDocumentLoaded);

  chrome.runtime.onMessage.removeListener(onRuntimeMessage);
  chrome.commands.onCommand.removeListener(handleCommand)}

function rapport_add_listeners()
{
  if (isListening)
    return;

  chrome.tabs.onUpdated.addListener(onTabUpdated);
  chrome.tabs.onCreated.addListener(onTabCreated);
  chrome.tabs.onActivated.addListener(onTabActivated);
  chrome.tabs.onDetached.addListener(onTabRemoved);
  chrome.tabs.onRemoved.addListener(onTabRemoved);

  chrome.webNavigation.onCompleted.addListener(onWebNavigationCompleted);
  chrome.webRequest.onBeforeRequest.addListener(onWebNavigation, { urls:["<all_urls>"], types: ["main_frame"]});
  chrome.webRequest.onBeforeRequest.addListener(onProcessRequest, { urls:["<all_urls>"], types: ["main_frame", "xmlhttprequest"]}, ["requestBody"]);
  chrome.webNavigation.onDOMContentLoaded.addListener(onDomDocumentLoaded);

  chrome.runtime.onMessage.addListener(onRuntimeMessage);
  chrome.commands.onCommand.addListener(handleCommand);

  isListening = true}

function activate_worker(onConclusionCB)
{
  ENV_I("Activate Rapport Web Extension");

  if (typeof onConclusionCB !== 'undefined' && onConclusionCB)
  {
    customizedEvents.onBackendResolution = new CustomizedEvent({
      displayName: "onBackendResolution",       
callback: onConclusionCB,                 
isSingleFire: true
    })}
  backend_disconnect();
  backend_connect()}

function backend_connect()
{
  try {
    backend = chrome.runtime.connectNative(backendName);
    backend.onMessage.addListener(onBackendMessage);
    backend.onDisconnect.addListener(() => {
      if (chrome.runtime.lastError) {
        backend = null;
        ENV_E('Disconnected from native host: ' + backendName + ", " + chrome.runtime.lastError.message)} else {
        ENV_W('Disconnected from native host: ' + backendName)}
      onBackendDisconnect()});
    
    

recoveryAttemptsMade = 0;
    
    rapport_service_started();

    heartbeat_manager.start()} catch (error) {
    ENV_E('Failed to connect to native host: ' + backendName + ', Error: ' + error.message)}
}

function backend_disconnect()
{
  if (backend) {
    backend.onMessage.removeListener();
    backend.onDisconnect.removeListener()}
  rapport_service_stopped()}

function rapport_service_started()
{
  if (rapportServiceStatus == rapportServiceStatusEnum.STOPPED)
  {
    rapportServiceStatus = rapportServiceStatusEnum.STARTED;
    ENV_I("Rapport Service started");
    rapport_add_listeners();
    getConfigurationFromBackend()}
}

function rapport_service_stopped()
{
  if (rapportServiceStatus == rapportServiceStatusEnum.STARTED)
  {
    rapportServiceStatus = rapportServiceStatusEnum.STOPPED;
    ENV_I("Rapport Service stopped");
    rapport_remove_listeners();
    del_all_dynamic_headers_rules();
    tabs_update_all()}
}

function get_header(header)
{
  var pos = header.indexOf(":", 0);
  var key = header.substr(0, pos);
  var val = header.substr(pos+2);

  var header = {};
  header.header = key;
  header.operation = "set";
  header.value = val;

  return header}








function create_rules(urls, isSignedHeader) 
{
  const headers = isSignedHeader
    ? [get_header(defaultHeaders.HTTPS_X), get_header(defaultHeaders.HTTPS_EXT_V2), get_header(defaultHeaders.HTTPS_SIGNED)]
    : [get_header(defaultHeaders.HTTPS_X), get_header(defaultHeaders.HTTPS_EXT)];

  const rules = [];
  let currentGroup = [];

  urls.forEach(url => {
    const escapedUrl = url.replace(/\./g, '\\.') + '/';
    currentGroup.push(escapedUrl);

    
if (currentGroup.length > 4 || currentGroup.join("|").length > 120) {
      currentGroup.pop(); 
rules.push(create_rule(currentGroup, headers));
      currentGroup = [escapedUrl]}
  });

  
if (currentGroup.length) {
    rules.push(create_rule(currentGroup, headers))}

  return rules}


function create_rule(urlGroup, headers) 
{
  return {
    id: dynamicRuleId++, 
    priority: 1,
    action: { type: "modifyHeaders", requestHeaders: headers },
    condition: { regexFilter: urlGroup.join("|"), resourceTypes: ['main_frame', 'xmlhttprequest', 'script'] }
  }}








function add_all_dynamic_headers_rules() 
{
  dynamicRuleId = 1; 
const signedSites = [];
  const commonSites = [];

  for (const url of protectedSites) {
    if (url.match(rapportSignedURL))
      signedSites.push(url);
    else
      commonSites.push(url)}

  const rules = [
    ...create_rules(signedSites, true),
    ...create_rules(commonSites, false)
  ];

  
chrome.declarativeNetRequest.updateDynamicRules({
    removeRuleIds: rules.map(rule => rule.id),
    addRules: rules
  }, () => {
    if (chrome.runtime.lastError) {
      
rules.forEach(rule => {
        chrome.declarativeNetRequest.updateDynamicRules({
          removeRuleIds: [rule.id],
          addRules: [rule]
        }, () => {
          if (chrome.runtime.lastError)
            ENV_E(chrome.runtime.lastError.message + "\n   Regex: " + rule.condition.regexFilter)})})}
  });

  ENV_I("Added " + (dynamicRuleId - 1) + " dynamic rules for " + protectedSites.length + " web sites")}

function del_all_dynamic_headers_rules() 
{
  chrome.declarativeNetRequest.getDynamicRules(function(rules) {
    const ruleIds = rules.map(rule => rule.id); 
const numberOfRules = ruleIds.length;

    chrome.declarativeNetRequest.updateDynamicRules({
      removeRuleIds: ruleIds
    }, function() {
      if (chrome.runtime.lastError) {
        ENV_W('Error removing rules: ' + chrome.runtime.lastError.message)} else {
        ENV_I("Removed " + numberOfRules + " dynamic rules")}
    })})}

function process_blacklisted_rule(details)
{
  if (details.tabId < 0 || details.url.startsWith("about:blank"))
    return;

  var message = {};
  var getTab = isChromium ? chrome.tabs.get : window.browser.tabs.get;

  getTab(details.tabId, function(current_tab) {
    if (is_prerendering(current_tab)) 
      return;

    add_mandatory_fields(message, "is_url_blacklisted",
              current_tab.windowId.toString(),
              details.tabId.toString(),
              details.requestId.toString(),
              true);
    message.url = details.url;
    send_native_message(message)})}

