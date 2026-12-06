 




function FileDownloader(downloadLink, downloadTarget, opts = {}) {

  
var self = this;



  
 this.downloadLink       = downloadLink;
  this.downloadTarget     = downloadTarget != null            ?   downloadTarget            :   "download_item";  
 this.onConflict         = opts.onConflict != null           ?   opts.onConflict           :   "overwrite";
  this.silentlyDownload   = opts.silentlyDownload != null     ?   opts.silentlyDownload     :   true;             
this.openWhenFinished   = opts.openWhenFinished != null     ?   opts.openWhenFinished     :   true;             
this.showInHistory      = opts.showInHistory != null        ?   opts.showInHistory        :   true;             
this.showProgress       = opts.showProgress != null         ?   opts.showProgress         :   true;             
this.progressTimeSample = opts.progressTimeSample != null   ?   opts.progressTimeSample   :   1000;             
this.setTimeoutLimit    = opts.setTimeoutLimit != null      ?   opts.setTimeoutLimit      :   true;
  this.timeoutLimit       = opts.timeoutLimit != null         ?   opts.timeoutLimit         :   30 *60*1000;
this.userNoteBeforeOpen = opts.notificationParams != null   ?   opts.notificationParams   :   UserMessage.existingMessages.installRapportPrompt.popupWindowType;
  

 var listenersAttached = {
    downloads: {
      onChanged: []
    }
  };

   var intervalsAttached = [];

   var timeoutsAttached = [];

   var myDownloadId;

   var myDownloadStatus = {
    wasCompleted: false,
    wasErased: false,
    wasTimedOut: false,
    trackingForTimeout: false
  };

   var customizedEvents = {
    onDownloadOpenedEvent: new CustomizedEvent({
      displayName: "onDownloadOpenedEvent",     
callback: null                            
}),
    onDownloadCompletedEvent: new CustomizedEvent({
      displayName: "onDownloadCompletedEvent",  
callback: null,                           
isSingleFire: true
    })
  };



  
 this.download = function(onStartedCB) {
    
if (downloadLink == null) {
      throw "FileDownloader: Bad arguments - parameter 'downloadLink' is mandatory for download!";
    }

    var onStartedCallback = null;
    if (self.openWhenFinished) {
      onStartedCallback = callbackBuilder_OnStarted([
        callbackAttacher_ById_WhenCompleted(specializedCallback_OpenDownloadedFile),
        onStartedCB
      ])} else {
      onStartedCallback = callbackBuilder_OnStarted([onStartedCB])}

    downloadFile(onStartedCallback)};

   this.load = function(downloadId, onLoadedCB) {
    chrome.downloads.search({id: downloadId}, function(downloadItems) {
      var loadedDownload = downloadItems[0]; 
if (loadedDownload && loadedDownload.state == "complete") {
        myDownloadId = downloadId;
        myDownloadStatus.wasCompleted = true;
        onLoadedCB(true)} else {
        onLoadedCB(false)}
    })};

   this.open = function() {
    if (!myDownloadStatus.wasCompleted) {
      myLog("Can't open unfinshed download!");
      return false}

    if (myDownloadStatus.wasErased) {
      myLog("Can't open erased download!");
      return false}
    
    openDownloadedFile(myDownloadId);
    return true};

   this.removeFromHistory = function() {
    removeFromHistoryById(myDownloadId)};



  
 this.onDownloadCompleted = function(onDownloadCompletedCB) {
    if (onDownloadCompletedCB) {
      customizedEvents.onDownloadCompletedEvent.setCallback(onDownloadCompletedCB)}
    
    return self};

   this.onDownloadOpened = function(onDownloadOpenedCB) {
    if (onDownloadOpenedCB) {
      customizedEvents.onDownloadOpenedEvent.setCallback(onDownloadOpenedCB)}
    
    return self};



  
  function globalCallback_WhenCompleted(downloadItemDelta) {
    var downloadId = downloadItemDelta.id ? downloadItemDelta.id : myDownloadId;
    if (self.silentlyDownload) {                  
chrome.downloads.setShelfEnabled(true)}

    if (!self.showInHistory && !self.openDownloadedFile) {
      
removeFromHistoryById(downloadId)}

    removeMappedListeners(["downloads"]);         
removeMappedIntervals();                      
removeMappedTimeouts();                       

myDownloadStatus.wasCompleted = (!myDownloadStatus.wasTimedOut);
    customizedEvents.onDownloadCompletedEvent.send([downloadId, myDownloadStatus.wasCompleted])}

   function globalCallback_OnChanged(downloadItemDelta) {
    
}

   function globalCallback_OnDownloadStarts(downloadId) {
    myLog("Download #" + downloadId + " started");
    myDownloadId = downloadId;
    initializeTimeoutTracking();  
followProgress(downloadId);   

attachCallback(callbackAttacher_ById_WhenCompleted, downloadId, globalCallback_WhenCompleted)}

   function specializedCallback_OpenDownloadedFile(downloadItemDelta) {
    openDownloadedFile(downloadItemDelta.id)}



    function callbackBuilder_OnStarted(customCallbacks = []) {
    var callback = function(downloadId) {
      globalCallback_OnDownloadStarts(downloadId);
      for (var i = 0;i < customCallbacks.length;i++) {
        var currCallback = customCallbacks[i];
        if (currCallback) {
          currCallback(downloadId)}
      }
    };
    return callback}

   function intervalBuilder_ProgressUpdater(params, customCallback) {
    var callback = function() {
      customCallback(params)};
    return callback}

   function targetedOnDownloadItemChange_ById_WhenCompleted(tgtDownloadId, downloadItemDelta, whenCompletedCB) {
    if (tgtDownloadId != downloadItemDelta.id ||
        downloadItemDelta.state == undefined || 
        downloadItemDelta.state.current != "complete") {
      return}

    whenCompletedCB(downloadItemDelta)}

   function targetedOnDownloadItemChange_ById_OnEvent(tgtDownloadId, downloadItemDelta, onChangedCB) {
    if (tgtDownloadId != downloadItemDelta.id) {
      return}

    onChangedCB(downloadItemDelta)}

   function callbackAttacher_ById_OnChanged(onChangedCB) {
    var attacherById = function(downloadId) {
      var listener = function(downloadItemDelta) {
        targetedOnDownloadItemChange_ById_OnEvent(downloadId, downloadItemDelta, onChangedCB)};

      listenersAttached.downloads.onChanged.push(listener);
      chrome.downloads.onChanged.addListener(listener)};

    return attacherById}

   function callbackAttacher_ById_WhenCompleted(whenCompletedCB) {
    var attacherById = function(downloadId) {
      var listener = function(downloadItemDelta) {
        targetedOnDownloadItemChange_ById_WhenCompleted(downloadId, downloadItemDelta, whenCompletedCB)};

      listenersAttached.downloads.onChanged.push(listener);
      chrome.downloads.onChanged.addListener(listener)};

    return attacherById}

   function attachCallback(attacher, identifier, callback) {
    attacher(callback)(identifier)}



    function initializeTimeoutTracking() {
    if (!self.setTimeoutLimit) {
      return}

    if (myDownloadStatus.trackingForTimeout) {
      return}

    var timeoutFunc = function() {
      myLog("Download #" + myDownloadId + " was timed out!");
      myDownloadStatus.wasTimedOut = true;
      globalCallback_WhenCompleted({})};

    timeoutsAttached.push(timeoutFunc);
    setTimeout(timeoutFunc, self.timeoutLimit);
    myDownloadStatus.trackingForTimeout = true}

   function followProgress(downloadId) {
    if (!self.showProgress) {
      return}

    updateProgressBar(0);         
intervalsAttached.push(       
setInterval(
        intervalBuilder_ProgressUpdater({downloadId: downloadId}, updateProgress),
        self.progressTimeSample
      )
    )}

   function updateProgressBar(prctg) {
    

 }

   function updateProgress(params) {
    if (!self.showProgress) {
      return}

    var downloadId = params ? params.downloadId : null;
    if (downloadId != null) {
      chrome.downloads.search({id: downloadId}, function(downloadItems) {
        var downloadItem = downloadItems[0];      
updateProgressBar(
          (downloadItem.bytesReceived   ? downloadItem.bytesReceived : 0)
          /
          (downloadItem.totalBytes > 0  ? downloadItem.totalBytes    : -1)
        )})}
  }


   function doBeforeDownloadStart() {
    if (self.silentlyDownload) {      
chrome.downloads.setShelfEnabled(false)}
  }

   function downloadFile(onStartedCallback) {
    myLog("Initiating download: " + self.downloadLink);
    doBeforeDownloadStart();
    chrome.downloads.download({
      url: self.downloadLink,
      filename: self.downloadTarget,
      conflictAction: self.onConflict,
    }, onStartedCallback)}

   function openDownloadedFile(downloadId) {
    myLog("Prompt for user gesture regarding Download ID #" + downloadId);

    
var openPrompt = new UserMessage(self.userNoteBeforeOpen);

    

var openDownloadedFileImpl = function(downloadId) {
      chrome.downloads.open(downloadId);
      customizedEvents.onDownloadOpenedEvent.send([downloadId])};

    
switch (self.userNoteBeforeOpen.type) {
      case UserMessage.MESSAGE_TYPES.BROWSER_BASED_NOTIFICATION:
        openPrompt.events.onNotificationClicked(function(notificationId) {
          openDownloadedFileImpl(downloadId);
          openPrompt.close()});
        break;

      case UserMessage.MESSAGE_TYPES.POPUP_WINDOW:
        openPrompt.events.onElementClicked(function(elementId, sender, responseCB) {
          if (elementId == "userGesture_openDownloadedFile") {
            openDownloadedFileImpl(downloadId)}
        });
        break;

      default:
        
break} 

    
openPrompt.send()}

   function removeMappedListeners(tgtTypes) {
    for (var type in listenersAttached) {

      if ((tgtTypes != null) && (!tgtTypes.includes(type))) {
        continue}

      if (listenersAttached.hasOwnProperty(type)) {
        for (var event in listenersAttached[type]) {
          if (listenersAttached[type].hasOwnProperty(event)) {
            for (var i = 0;i < listenersAttached[type][event].length;i++) {
              myLog("Clearing listener #" + i + " for chrome." + type + "." + "event");
              chrome[type][event].removeListener(listenersAttached[type][event][i])}
          }
        }
      }

    }
  }

   function removeMappedIntervals() {
    for (var i = 0;i < intervalsAttached.length;i++) {
      clearInterval(intervalsAttached[i])}
  }

   function removeMappedTimeouts() {
    for (var i = 0;i < timeoutsAttached.length;i++) {
      clearTimeout(timeoutsAttached[i])}
  }

   function removeFromHistoryById(downloadId) {
    if (myDownloadStatus.wasErased) {                               
myLog("Download #" + downloadId + " was already erased");
      return}

    chrome.downloads.erase({id:downloadId}, function() { 
      myLog("Download #" + downloadId + " ersaed from history");
      myDownloadStatus.wasErased = (myDownloadId == downloadId)})}

   function myLog(msg) {
    debugLog("FileDownloader::" + msg)}

}
