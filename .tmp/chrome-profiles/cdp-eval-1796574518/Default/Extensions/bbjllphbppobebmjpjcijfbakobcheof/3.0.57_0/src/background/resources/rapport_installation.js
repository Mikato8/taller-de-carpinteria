 




function RapportInstallation() {

  
var self = this;



  
 this.useFreshInstaller = true;



  
 var rapportDataCookie = {
    idenetifier: {                         
domains: [
        "www.splash-screen.net",
        "jp.splash-screen.net",
        "de.splash-screen.net",
        "qa-stage.splash-screen.net"
      ],
      name: "rapport_download_info"   
    },
    parser: function(cookie) {             
if (!cookie || !cookie.value) {
        return null}

      var cookieValues = cookie.value.split("&");
      var result = {};
      for (var i = 0;i < cookieValues.length;i++) {
        var currPair = cookieValues[i].split("=");
        if (currPair.length < 2) {
          continue}
        var currKey = currPair[0];
        var currVal = currPair[1];
        result[currKey] = currVal}
      return result}
  };

  
var trustedDownloadLinks = [/^https:\/\/[^\/]*?\.trusteer\.com\/.*$/
  ];


  
 this.getInstallationStatus = function(onRecievedCB) {
    syncInstallationStatus(onRecievedCB)};

   this.isInstallationPossible = function(onResolvedCB) {
    resolveInstallationData(function(installationData) {
      if (installationData) {
        onResolvedCB(true)} else {
        onResolvedCB(false)}
    })};

   this.getInstallationData = function(onResolvedCB) {
    resolveInstallationData(function(installationData) {
      onResolvedCB(installationData)})};

   this.installRapport = function(userMessage = null, onInstallationStartCB = null) {
    if (userMessage == null) {
      userMessage = RapportInstallation.defaultInstallationMessage}

    self.markInstallationOfferMade();  
resolveInstallationData(installRapportImpl(onInstallationStartCB, userMessage))};

   this.markInstallationOfferMade = function() {
    syncInstallationStatus(function(installationStatus) {
      if (!installationStatus.installationOffersMade) {
        installationStatus.installationOffersMade = true;
        chrome.storage.local.set({"installationStatus": installationStatus})}
    })};

   this.markInstalled = function() {
    syncInstallationStatus(function(installationStatus) {
      if (!installationStatus.wasInstalled) {
        installationStatus.wasInstalled = true;
        chrome.storage.local.set({"installationStatus": installationStatus})}
    })};


  
 function syncInstallationStatus(onSyncedCB) {
    chrome.storage.local.get("installationStatus", function(items) {        
var updatedInstallationStatus = null;
      if (items.installationStatus) {                                       
updatedInstallationStatus = items.installationStatus} else {                                                              
updatedInstallationStatus = clone(RapportInstallation.initalInstallationStatus)}

      chrome.storage.local.set({"installationStatus": updatedInstallationStatus});
      onSyncedCB(updatedInstallationStatus)})}

   function resolveInstallationData(onResolvedCB) {

    

var dataResolved = false; 
    for (var i=0;i < rapportDataCookie.idenetifier.domains.length;i++) {

      

(function(currIndex) {

        
var currDomain = rapportDataCookie.idenetifier.domains[currIndex];
        chrome.cookies.getAll({domain: currDomain, name: rapportDataCookie.idenetifier.name}, function(cookiesFound) {
          if (dataResolved) {
            return}

          var installationData = rapportDataCookie.parser(cookiesFound[0]);
          if (installationData &&
                Object.keys(installationData).length > 0) {   
installationData.refering_url = window.atob(installationData.refering_url);
            installationData.download_link = window.atob(installationData.download_link);
            chrome.storage.local.set({"lkgInstallationData": installationData});
            dataResolved = true;
            onResolvedCB(installationData)} else if (currIndex == rapportDataCookie.idenetifier.domains.length-1) {
            myLog("No data cookie - addressing local storage");
            dataResolved = true;                              
chrome.storage.local.get("lkgInstallationData", function(items) {
              onResolvedCB(items.lkgInstallationData)})}
        })})(i)}
  }

   function installRapportImpl(onInstallationStartCB, userMessage) {
    var functionImpl = function(installationData) {
      myLog("Installation process started");

      

if (!installationData || !installationData.download_link) {
        if (onInstallationStartCB) {
          onInstallationStartCB({installationDidStart: false, details: "no_installation_data"})}
        myLog("No installation data - installation cancelled");
        return}

      
if (self.useFreshInstaller) {
        startInstallation_InstallLatest(onInstallationStartCB, userMessage, installationData)} else {
        lastInstallerRetrival_Get(function(storedDownloadData) {
          startInstallation_UseAvailable(onInstallationStartCB, userMessage, installationData, storedDownloadData)})}
    };

    return functionImpl}

   function startInstallation_UseAvailable(onInstallationStartCB, userMessage, 
      installationData, storedDownloadData, allowFallbackToLatest = true) {

    
if (!storedDownloadData) {
      if (!allowFallbackToLatest) {
        onInstallationStartCB({installationDidStart: false, details: "no_existing_installer_data"})} else {
        startInstallation_InstallLatest(onInstallationStartCB, userMessage, installationData)}
      return}

    
var setupExecutable = new FileDownloader(null, null, {notificationParams: userMessage});
    setupExecutable.load(storedDownloadData.downloadId, function(successfulLoad) {
      if (!successfulLoad) {
        if (!allowFallbackToLatest) {
          onInstallationStartCB({installationDidStart: false, details: "no_existing_installer_file"})} else {
          startInstallation_InstallLatest(onInstallationStartCB, userMessage, installationData)}
        return}

      

setupExecutable.onDownloadOpened(function(downloadId) {
        myLog("Installation attempt is underway - using available installer");
        logInstallationAttempt(downloadId, installationData);
        if (onInstallationStartCB) {
          onInstallationStartCB({installationDidStart: true, details: "existing_installer"})}
      });

      if (!setupExecutable.open()) {
        onInstallationStartCB({installationDidStart: false, details: "failed_to_open_download"})}
    })}

   function startInstallation_InstallLatest(onInstallationStartCB, userMessage, installationData) {
    var setupExecutable = null;
    try {
      
setupExecutable = new FileDownloader(resolveDownloadLink(installationData), 
                                           "Trusteer/RapportSetup.exe",
                                           {notificationParams: userMessage})} catch (e) {
      myLog("Exception: " + e);
      onInstallationStartCB({installationDidStart: false, details: "exception_on_install_latest"});
      return}

    
setupExecutable.onDownloadCompleted(function(downloadId, successfulDownload) {
      myLog("Setup executable download ended with success_status == " + successfulDownload);
      if (successfulDownload) {
        lastInstallerRetrival_Set(downloadId)} else {
        onInstallationStartCB({installationDidStart: false, details: "failed_to_complete_download"})}
    });

    

setupExecutable.onDownloadOpened(function(downloadId) {
      myLog("Installation attempt is underway - using fresh installer");
      logInstallationAttempt(downloadId, installationData);
      if (onInstallationStartCB) {
        onInstallationStartCB({installationDidStart: true, details: "fresh_installer"})}
    });

    
setupExecutable.openWhenFinished = true; 
setupExecutable.download(function(downloadId) {
      if (!downloadId) {
        myLog("Failed to start the download of the setup executable");
        onInstallationStartCB({installationDidStart: false, details: "failed_to_start_download"})}
    })}

   function lastInstallerRetrival_Set(downloadId) {
    chrome.storage.local.set({"lastInstallerRetrival": {
      downloadId: downloadId,
      downloadedOn: (new Date()).toJSON()
    }})}

   function lastInstallerRetrival_Get(callback) {
    if (callback) {
      chrome.storage.local.get("lastInstallerRetrival", function(items) {
        if (items.lastInstallerRetrival) {
          callback(items.lastInstallerRetrival)} else {
          callback(null)}
      })}
  }

   function logInstallationAttempt(downloadIdToLog, installationDataToLog) {

    
var currInstallationAttempt = {
      num: null,
      time: (new Date()).toJSON(),
      downloadId: downloadIdToLog,
      installationData: installationDataToLog
    };

    
syncInstallationStatus(function(installationStatus) {

      
if (!installationStatus.installationOffersMade) {
        installationStatus.installationOffersMade = true}

      
if (installationStatus.installationAttempts.length > 0) {
        currInstallationAttempt.num = installationStatus.installationAttempts.slice(-1)[0].num + 1;
        if (installationStatus.installationAttempts.length == RapportInstallation.maxLoggedAttempts) {
          installationStatus.installationAttempts.shift()}
      } else {
        currInstallationAttempt.num = 1}

      installationStatus.installationAttempts.push(currInstallationAttempt);
      chrome.storage.local.set({"installationStatus": installationStatus})})}

   function resolveDownloadLink(installationData) {
    if (!installationData || !installationData.download_link) {
      myLog("Can't resolve download link with no installation data");
      throw "No installation data";
    }

    downloadLink = installationData.download_link;

    
if (downloadLink.match(/^[Hh][Tt][Tt][Pp]:\/\/.*/)) {
      downloadLink = downloadLink.replace(/^[Hh][Tt][Tt][Pp]:\/\//, "https://")}

    
var isAuthentic = false;
    for (var i = 0;i < trustedDownloadLinks.length;i++) {
      if (downloadLink.toLowerCase().match(trustedDownloadLinks[i])) {
        isAuthentic = true;
        break}
    }

    if (!isAuthentic) {
      myLog("Unauthentic download link!!!");
      return null}

    
var isVisuallyImpaired = (installationData.visual_imp == "1") || 
                             (installationData.visual_imp == "true");

    
try {
      downloadLink = downloadLink.replace(/[^/]+?\.exe/, 
        "RapportSetup_S" + (isVisuallyImpaired ? "VI" : "") + ".exe");
      myLog("Download link resolved: " + downloadLink)} catch (e) {
      myLog("Failed to resolve download link");
      return null}

    return downloadLink}

   function myLog(msg) {
    debugLog("RapportInstallation::" + msg)}

}




 RapportInstallation.initalInstallationStatus = {
  installationOffersMade: false, 
wasInstalled: false,
  installationAttempts: []
};

 RapportInstallation.maxLoggedAttempts = 10;

 RapportInstallation.defaultInstallationMessage = UserMessage.existingMessages.installRapportPrompt.popupWindowType;
