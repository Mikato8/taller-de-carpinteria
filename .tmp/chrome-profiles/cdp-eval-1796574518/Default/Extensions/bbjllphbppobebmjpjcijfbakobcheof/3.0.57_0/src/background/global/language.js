





function Language() {

  
var self = this;



  
 var customizedLocale = null;

   var listenersAttached = {
    runtime: {
      onMessage: []
    }
  };

   var strings = {
    rapport: {},
    chrome: {}
  };



  
initialize();

   function initialize() {
    initalization_AllowIndirectQueries()}

   function initalization_AllowIndirectQueries() {
    attachCallback(callbackAttacher_ByMsgOrigin_OnRuntimeMessage, "i18n", function(msg, sndr, responseCB) {

      

if (RapportExtManagment.trustedMessageSenders.includes(sndr.id)) {
        if (!msg || !msg.type) {
          responseCB(null); 
          return}

        if (msg.type == "get_string") {
          responseCB(self.getMessage(msg.content))} else {
          responseCB(null)}
      }
    })}



  
 this.setRapportStrings = function(rapportStrings) {
    
strings.rapport = rapportStrings};

   this.setCustomizedChromeLocale = function(localeToSet, onCompletedCB) {
    
customizedLocale = localeToSet;
    if (localeToSet == null) {
      onCompletedCB(true);
      return}

    var xhr = new XMLHttpRequest();
    xhr.onload = function() {
      var success;
      if (xhr.responseText) {
        try {
          strings.chrome = JSON.parse(xhr.responseText);
          success = true} catch (e) {
          myLog("Unable to resolve Chrome strings for locale " + localeToSet);
          success = false}
      } else {
        myLog("No response text for XHR!");
        success = false}
      onCompletedCB(success)};

    xhr.open('GET', chrome.extension.getURL("_locales/" + customizedLocale + "/messages.json"));
    xhr.send()};

   this.getMessage = function(msgObj) {
    if (!msgObj || !msgObj.stringName) {
      return null}

    switch (msgObj.target.toLowerCase())
    {
      case "rapport":
        return messageGetter_Rapport(msgObj);

      case "chrome":
        return messageGetter_Chrome(msgObj);

      default:
        return null}
  };



  
 function parseChromeMsgString(string, subs) {
    if (!subs) {
      return string}

    var inStringVariables = string.match(/\$.+?\$/g);
    if (!inStringVariables) {
      return string}

    var parsedString = string;
    for (var i = 0;i < inStringVariables.length;i++) {
      if (subs.length <= i) {
        break}

      var subStringVal;
      if (strings.chrome.strings[subs[i]]) {
        subStringVal = strings.chrome.strings[subs[i]]} else {
        subStringVal = subs[i]}

      parsedString = parsedString.replace(inStringVariables[i], subStringVal)}

    return parsedString}

   function messageGetter_Chrome(msgObj) {
    if (customizedLocale) {
      

if (strings.chrome[msgObj.stringName]) {
        return parseChromeMsgString(strings.chrome[msgObj.stringName], msgObj.stringSubs)}
    } else {
      if (msgObj.stringSubs) {
        for (var j = 0;j < msgObj.stringSubs.length;j++) {
          var resolvedSub = chrome.i18n.getMessage(msgObj.stringSubs[j]);
          if (resolvedSub) {
            msgObj.stringSubs[j] = resolvedSub}
        }
      }

      return chrome.i18n.getMessage(msgObj.stringName, msgObj.stringSubs)}

    myLog("Failed to retrieve string for msg: " + msgObj);
    return null}

   function messageGetter_Rapport(msgObj) {
    if (strings.rapport[msgObj.stringName]) {
      return strings.rapport[msgObj.stringName]} else {
      myLog("Failed to retrieve string for msg: " + msgObj);
      return null}
  }

   function targetedOnRuntimeMessage_OnEvent(tgtOrigin, msg, sender, responseCB, onRuntimeMessageCB) {
    if (msg && msg.origin == tgtOrigin) {
      onRuntimeMessageCB(msg, sender, responseCB)}
  }

   function callbackAttacher_ByMsgOrigin_OnRuntimeMessage(onRuntimeMessageCB) {
    var attacherByMsgSender = function(tgtOrigin) {
      var listener = function(msg, sender, responseCB) {
        targetedOnRuntimeMessage_OnEvent(tgtOrigin, msg, sender, responseCB, onRuntimeMessageCB)};

      listenersAttached.runtime.onMessage.push(listener);
      chrome.runtime.onMessage.addListener(listener)};

    return attacherByMsgSender}

   function attachCallback(attacher, identifier, callback) {
    attacher(callback)(identifier)}

   function myLog(msg) {
    debugLog("Language::" + msg)}

}
