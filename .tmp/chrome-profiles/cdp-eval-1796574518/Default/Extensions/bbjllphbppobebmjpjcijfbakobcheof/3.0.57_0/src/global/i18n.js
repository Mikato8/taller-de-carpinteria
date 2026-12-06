




var I18N_INTERFACE = new (function I18NInterface() {
  


var self = this;



  
 this.injectLocalizedStringsToHTML = function() {
    var stringElements = document.getElementsByClassName("I18NInterface_LocalizedString");
    for (var i = 0;i < stringElements.length;i++) {
      try {
        (function(currElement) {
          var stringData = currElement.getAttribute("data-string-props").replace(/\'/g,"\"");
          var stringDataObj = JSON.parse(stringData);
          self.getMessage(stringDataObj, function(resolvedString) {
            currElement.innerHTML = resolvedString})})(stringElements[i])} catch (e) {
        
console.log("Failed to resolve string for element " + currElement)}
    }
  };

   this.getMessage = function(msgData, onResolvedCB) {
    if (!msgData) {
      onResolvedCB(null);
      return}

    retrieveMsgString(getPrimaryMsg(msgData), function(resolvedString) {
      if (resolvedString) {
        onResolvedCB(resolvedString)} else {
        retrieveMsgString(getBackupMsg(msgData), function(resolvedString) {
          onResolvedCB(resolvedString)})}
    })};



  
 function directStringRetrieveal_IsAvailable() {
    return (typeof language !== 'undefined')}

   function directStringRetrieveal_Get(msgObj) {
    return language.getMessage(msgObj)}

   var retrieveMsgString = function(msgObj, onResolvedCB) {
    if (!msgObj) {
      onResolvedCB(null);
      return}

    if (directStringRetrieveal_IsAvailable()) {
      


onResolvedCB(directStringRetrieveal_Get(msgObj))} else {
      


chrome.runtime.sendMessage({
        origin: "i18n",
        type: "get_string",
        content: msgObj
      }, onResolvedCB)}
  };

   var getPrimaryMsg = function(msgData) {
    if (!msgData) {
      return null}
    return msgData.primary};

   var getBackupMsg = function(msgData) {
    if (!msgData) {
      return null}
    return msgData.backup}})();
