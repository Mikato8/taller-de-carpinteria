 



function RapportExtManagment() {

  
var self = this;



  
 this.extensionPermissions = [];



  
 var rapportInstallation = new RapportInstallation();

   var timeoutsAttached = {
    installationReminder: null
  };

  var customizedEvents = {
    onRapportInstallationStatusResolved: null  
};



  
 this.start = function () {
    try {
      if (typeof chrome.permissions !== 'undefined') {
        chrome.permissions.getAll((grantedPermissions) => {
          self.extensionPermissions = [
            ...(grantedPermissions.permissions || []),
            ...(grantedPermissions.origins || []),
          ];
          
          myLog(`Management run started\nExtension's permissions: ${JSON.stringify(self.extensionPermissions)}`);
          runStep_ActivateWorker(runStep_VerifyWorkerActivation);
        });
      } else {
        myLog('chrome.permissions is not available. Continuing without checking permissions.');
        runStep_ActivateWorker(runStep_VerifyWorkerActivation);
      }
    } 
    catch (error) {
      myLog('Error in start():', error);
    }
  };

  /**
   * Formatted user message (notification) to be displayed on demand.
   * Empty string or null will produce no message.
   * MINIMAL REQUIRED PERMISSIONS: ["notifications"]
   */
  this.makeUserNotification = function(msg) {
    if (!msg || msg === "") {
      return;
    }

    new UserMessage({
      type: UserMessage.MESSAGE_TYPES.BROWSER_BASED_NOTIFICATION,
      data: {
        type: "basic",
        iconUrl: chrome.extension.getURL("icons/rapport_128_circular.png"),
        title: "IBM Security Rapport",
        message: msg
      }
    }).send();
    
  };



  // --- Private Methods --- //

  /**
   * ---------------------------------------------------------------------------------------------------------------
   *    RUN STEPS
   *        Since JS is event driven, each step of RapportExtManagment's run is segmented into a function.
   *        This function is fired (probably) by a callback which is called in a former step.
   */

   function runStep_VerifyWorkerActivation(activatedSuccessfully) {
    if (activatedSuccessfully) {
      if (self.extensionPermissions.includes("storage")) {
        installationReminder_Clear();  
rapportInstallation.markInstalled()}

      return}

    myLog("Rapport is unavailable");
    if (self.extensionPermissions.includes("storage")) {
      rapportInstallation.getInstallationStatus(runStep_HandleUnavailableRapport)} else {
      myLog("Insufficient permissions to fully handle unavailable Rapport");
      runStep_HandleUnavailableRapport({insufficientPermissions: true})}
    
  }

   function runStep_ActivateWorker(onConclusionCB) {
    try {
      

if (is_worker_active()) {
        onConclusionCB(true);
        return}

      
pageAction_Deactivate();

      
activate_worker(onConclusionCB)} 
    catch (error) {
      myLog('Error in runStep_ActivateWorker():', error);
      onConclusionCB(false)}
  }

   function runStep_ActivateLegacyMode() {
    if (self.extensionPermissions.includes("storage")) {
      installationReminder_Clear()}

    pageAction_Deactivate()}

   function runStep_TrackOngoingInstallation(opts = {}, ongoingAttempt = null, onFinishedCB = null) {
    var userMessages = opts.userMessages ? opts.userMessages : {};

    
var timePassed;
    if (ongoingAttempt && ongoingAttempt.time) {
      timePassed = Date.now() - (new Date(ongoingAttempt.time).getTime())} else {
      timePassed = 0}

    myLog("Installation tracking started (time passed == " + timePassed + ")");

    
var nextTimeoutTime = RapportExtManagment.installationSampling.hangingInstallationTimeout - timePassed;
    if (nextTimeoutTime < 0) {
      nextTimeoutTime = 0}

    
var hangingInstallationDetector = null;
    var installationSampler = null;

    
if (customizedEvents.onRapportInstallationStatusResolved) {
      customizedEvents.onRapportInstallationStatusResolved.deactivate()}

    customizedEvents.onRapportInstallationStatusResolved = new CustomizedEvent({
      displayName: "onRapportInstallationStatusResolved",
      callback: null,
      isSingleFire: true
    });

    customizedEvents.onRapportInstallationStatusResolved.setDeactivator(function() {
      clearInterval(installationSampler);
      clearTimeout(hangingInstallationDetector)});

    
customizedEvents.onRapportInstallationStatusResolved.setCallback(function(resolution) {
      var resolutionMsg = null;
      clearInterval(installationSampler);
      if (resolution.installationSucceeded) {
        clearTimeout(hangingInstallationDetector);
        installationReminder_Clear();
        resolutionMsg = new UserMessage(UserMessage.existingMessages.installationSuccess.popupWindowType)} else {
        myLog("Installation seems to be hanging");
        
resolutionMsg = new UserMessage({
          type: UserMessage.MESSAGE_TYPES.BROWSER_BASED_NOTIFICATION,
          updateId: "installation_prompt",
          data: {
            type: "basic",
            iconUrl: chrome.extension.getURL("icons/rapport_128_circular.png"),
            title: language.getMessage({'target': 'chrome', 'stringName': 'IBMSecurity', 'stringSubs': ['ProductName']}),
            message: language.getMessage({'target': 'chrome', 'stringName': 'InstallationTracking_5', 'stringSubs': ['ProductName']}),
            requireInteraction: true
          }
        })}

      
resolutionMsg.send();

      if (onFinishedCB) {
        onFinishedCB(resolution)}
    });

    
var checkInstallationStatus = function(isFinalCheck) {
      runStep_ActivateWorker(function(activatedSuccessfully) {
        if (activatedSuccessfully) {
          customizedEvents.onRapportInstallationStatusResolved.send([{
            installationSucceeded: true, 
            reason: "success"
          }])} else if (!activatedSuccessfully && isFinalCheck) {
          customizedEvents.onRapportInstallationStatusResolved.send([{
            installationSucceeded: false, 
            reason: "installation_hangs"
          }])}
      })};
    
    
installationSampler = setInterval(function() {
      checkInstallationStatus(false)}, RapportExtManagment.installationSampling.activationSamplingInterval);

    

hangingInstallationDetector = setTimeout(function() {
      checkInstallationStatus(true)}, nextTimeoutTime)}

   function runStep_InstallRapport(opts = {}, onFinishedCB = null) {
    myLog("Going to try and install Rapport");

    


if (opts.isFirstAttempt) {
      rapportInstallation.markInstallationOfferMade()}

    


installationReminder_Set();
    
    
pageAction_AllowToInstall();

    
var userMessages = opts.userMessages ? opts.userMessages : {};
    if (opts.installLatest != null) {
      rapportInstallation.useFreshInstaller = opts.installLatest}
    
    
rapportInstallation.installRapport(userMessages.promptMsg, function(installerResponse) {
      myLog("Installation responded: " + JSON.stringify(installerResponse));

      


if (!installerResponse.installationDidStart) {

        self.makeUserNotification(userMessages.failed2StartMsg ?     
userMessages.failed2StartMsg : ""
        );

        if (onFinishedCB) {                                          
onFinishedCB({
            installationSucceeded: false, 
            reason: "failed_to_start", 
            details: installerResponse.details
          })}

        return}

      pageAction_InstallationStarted();                              
runStep_TrackOngoingInstallation(opts, null, onFinishedCB)})}

   function runStep_RefocusOnReferer() {
    rapportInstallation.getInstallationData(function(installationData) {
      if (installationData && installationData.refering_url) {
        chrome.tabs.query({url: installationData.refering_url}, function(refererTabs) {
          var tgtTab = refererTabs ? refererTabs[0] : null;  
if (tgtTab) {
            chrome.tabs.update(tgtTab.id, {active: true})}
        })}
    })}

   function runStep_HandleUnavailableRapport(installationStatus) {

    

if ((!installationStatus) || 
          (Object.keys(installationStatus) == 0) ||
          (installationStatus.insufficientPermissions)) {
      myLog("Can't proceed with unknown installation status: " + JSON.stringify(installationStatus));
      runStep_ActivateLegacyMode();
      return}

    

if (installationTracking_AttemptMadeRecently(installationStatus)) {
      myLog("Assuming scenario: ongoing installation");
      pageAction_InstallationStarted();
      var latestAttempt = installationStatus.installationAttempts[installationStatus.installationAttempts.length-1];
      runStep_TrackOngoingInstallation({}, latestAttempt, runStep_ExamineInstallationOutcome);
      return}

    
if (!installationStatus.wasInstalled && 
          !installationStatus.installationOffersMade) {
      




rapportInstallation.isInstallationPossible(function(isInstallationPossible) {
        if (isInstallationPossible) {
          myLog("Assuming scenario: new user");
          runStep_InstallRapport({installLatest: true, isFirstAttempt: true}, runStep_ExamineInstallationOutcome);
          runStep_RefocusOnReferer()} else {
          myLog("Assuming scenario: old mode (not a fresh extension + no helper + no installation data)");
          runStep_ActivateLegacyMode()}
      })} else if (!installationStatus.wasInstalled &&
                  installationStatus.installationAttempts &&
                  installationStatus.installationAttempts.length > 0) {
      

myLog("Assuming scenario: failed installation");
      runStep_InstallRapport({
        installLatest: true,
        userMessages: {
          promptMsg: UserMessage.existingMessages.installRapportRetry.popupWindowType
        }
      }, runStep_ExamineInstallationOutcome)} else if (installationStatus.wasInstalled) {
      


myLog("Assuming scenario: failed start")} else {
      

myLog("Assuming scenario: user ignored");

      
installationReminder_Track()}

  }

   function runStep_ExamineInstallationOutcome(installationOutcome) {
    myLog("Installation is over with outcome: " + JSON.stringify(installationOutcome));
    if (!installationOutcome.installationSucceeded) {
      if (installationOutcome.reason === "failed_to_start" && 
            installationOutcome.details === "no_installation_data") {
        
myLog("Assuming old mode - no installation data");
        runStep_ActivateLegacyMode();
        return}

      
pageAction_AllowToInstall()}
  }


    function pageAction_InstallationStarted() {
    


return;
    
    chrome.tabs.query({}, function(tabs) {
      for (var i = 0;i < tabs.length;i++) {
        chrome.pageAction.setIcon({tabId: tabs[i].id, path: ""});
        chrome.pageAction.setPopup({tabId: tabs[i].id, path: ""});
        chrome.pageAction.show(tabs[i].id)}
    })}

   function pageAction_AllowToInstall() {
    


return;

    chrome.tabs.query({}, function(tabs) {
      for (var i = 0;i < tabs.length;i++) {
        chrome.pageAction.setIcon({tabId: tabs[i].id, path: ""});
        chrome.pageAction.setPopup({tabId: tabs[i].id, path: ""});
        chrome.pageAction.show(tabs[i].id)}
    })}

   function pageAction_Deactivate() {
    


return;

    chrome.tabs.query({}, function(tabs) {
      for (var i = 0;i < tabs.length;i++) {
        chrome.pageAction.hide(tabs[i].id)}
    })}


    function installationTracking_AttemptMadeRecently(installationStatus) {
    var installationAttempts = installationStatus.installationAttempts;
    var lastAttempt = installationAttempts ? installationAttempts[installationAttempts.length-1] : null;
    if (lastAttempt &&
          lastAttempt.time &&
          (Date.now() - new Date(lastAttempt.time).getTime()) <= RapportExtManagment.installationSampling.hangingInstallationTimeout) {
        return true}

    return false}

   function installationReminder_Set() {
    
var newReminderItem = clone(RapportExtManagment.installationReminderTemplate);
    newReminderItem.nextReminder = (new Date()).getTime() + (RapportExtManagment.installationSamplingInterval);
    newReminderItem.shouldRemind = true;

    

chrome.storage.local.set({"installationReminder": newReminderItem});
    installationReminder_Track(newReminderItem)}

   function installationReminder_Track(installationReminder = null) {
    if (installationReminder) {
      installationReminder_TrackImpl(installationReminder)} else {
      chrome.storage.local.get("installationReminder", function(items) {
        installationReminder_TrackImpl(items.installationReminder)})}
  }

   function installationReminder_TrackImpl(installationReminder) {

    
if (!installationReminder) {
      

installationReminder_Set();
      return}

    
if (!installationReminder.shouldRemind) {
      installationReminder_Clear();
      return}

    
if (timeoutsAttached.installationReminder) {
      clearTimeout(timeoutsAttached.installationReminder);
      timeoutsAttached.installationReminder = null}

    
var nextTimeout = installationReminder.nextReminder - (new Date()).getTime();
    if (!nextTimeout) {
      myLog("Failed to set an active reminder");
      return}

    
timeoutsAttached.installationReminder = setTimeout(function() {

      
installationReminder_Clear(function() { 

        

runStep_ActivateWorker(function(activatedSuccessfully) {

          
if (activatedSuccessfully) {
            return}

          
rapportInstallation.getInstallationStatus(function(installationStatus) {
            if (installationTracking_AttemptMadeRecently(installationStatus)) {
              

installationReminder_Set()} else {
              

runStep_InstallRapport(installationReminder_ResolveInstallationOptions(installationStatus),
                runStep_ExamineInstallationOutcome)}
          })})})}, nextTimeout >= 0 ? nextTimeout : 0)}

   function installationReminder_ResolveInstallationOptions(installationStatus) {
    var result = {
      userMessages: {}
    };

    if (installationStatus.installationOffersMade &&
          installationStatus.installationAttempts &&
          installationStatus.installationAttempts.length > 0) {
      
result.installLatest = true;
      result.userMessages.promptMsg = UserMessage.existingMessages.installRapportRetry.popupWindowType} else {
      
result.installLatest = false;
      result.userMessages.promptMsg = UserMessage.existingMessages.installRapportReminder.popupWindowType}

    return result}

   function installationReminder_Clear(onClearedCB = null) {
    
if (timeoutsAttached.installationReminder) {
      clearTimeout(timeoutsAttached.installationReminder);
      timeoutsAttached.installationReminder = null}

    
chrome.storage.local.set({"installationReminder": RapportExtManagment.installationReminderTemplate}, function() {
      if (onClearedCB) {
        onClearedCB()}
    })}


    function isLegacyMode() {
    try {
      return (ret === "[nikko]extension_initialized")} catch (e) {
      return false}
  }

   function myLog(msg) {
    debugLog("RapportExtManagment::" + msg)}

}





 RapportExtManagment.installationSamplingInterval = 24*60*60*1000; 
 RapportExtManagment.installationReminderTemplate = {
  shouldRemind: false,
  nextReminder: null
};

 RapportExtManagment.installationSampling = {
  activationSamplingInterval: 30  *(1000),
  hangingInstallationTimeout: 30  *(60*1000)
};
 RapportExtManagment.trustedMessageSenders = [
  "bbjllphbppobebmjpjcijfbakobcheof",
  "fimiaffeeiecbcgoinikokhkpkeffeke",
  chrome.runtime.id
];
