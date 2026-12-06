








function UserMessage(uMsg) {

  
var self = this;



  
 var msg = uMsg;

   var listenersAttached = {
    notifications: {
      onButtonClicked: [],                  
onClicked: [],                        
onClosed: []                          
},
    runtime: {
      onMessage: []                         
},
    windows: {
      onRemoved: [],                        
onFocusChanged: []                    
}
  };

   var customizedEvents = {
    browserBasedNotifications: msg.type != UserMessage.MESSAGE_TYPES.BROWSER_BASED_NOTIFICATION ? {} : {
      onMessageCreated: new CustomizedEvent({
        displayName: "browserBasedNotifications.onMessageCreated",  
callback: null                                              
}),
      onMessageCleared: new CustomizedEvent({                       
displayName: "browserBasedNotifications.onMessageCleared",  
callback: null                                              
}),
      onMessageClosed: new CustomizedEvent({                        
displayName: "browserBasedNotifications.onMessageClosed",   
callback: null                                              
})
    },
    popupWindow: msg.type != UserMessage.MESSAGE_TYPES.POPUP_WINDOW ? {} : {
      onMessageCreated: new CustomizedEvent({
        displayName: "popupWindow.onMessageCreated",                
callback: null                                              
}),
      onMessageCleared: new CustomizedEvent({                       
displayName: "popupWindow.onMessageCleared",                
callback: null                                              
}),
      onMessageClosed: new CustomizedEvent({                        
displayName: "popupWindow.onMessageClosed",                 
callback: null                                              
}),
      onElementClicked: new CustomizedEvent({
        displayName: "popupWindow.onElementClicked",                
callback: null                                              
})
    }
  };

   var interfaceFunctions = {
    send: function() {
      


}, 

    close: function() {
      


}
  };

   var afterCloseRoutine = function() {
    if (!status.sent || status.closed) {
      return}

    status.closed = true;
    myLog("Closed " + self.id);
    delete UserMessage.activeMessages[self.updateId]};

  var status = {
    sent: false,
    closed: false
  };


  
 this.type = msg ? msg.type : null;

   this.id = "msg_" + UserMessage.generateIdNumber();

   this.updateId = msg && msg.updateId ? msg.updateId.toString() : this.id;

   this.events = {
    


};



  
 this.send = function() {
    if (status.sent) {
      return}

    if (UserMessage.activeMessages[self.updateId]) {
      UserMessage.activeMessages[self.updateId].close()}

    interfaceFunctions.send();

    UserMessage.activeMessages[self.updateId] = self;
    status.sent = true;
    myLog("Sent " + self.id)};


   this.close = function() {
    if (!status.sent || status.closed) {
      return}

    interfaceFunctions.close();
    afterCloseRoutine()};

   this.availableEvents = function() {
    Object.keys(self.events)};



  
 buildMsg();



  
 function buildMsg() {
    switch (self.type) {

      case UserMessage.MESSAGE_TYPES.BROWSER_BASED_NOTIFICATION:
        



buildMsg_BrowserBasedNotification();
        break;

      case UserMessage.MESSAGE_TYPES.POPUP_WINDOW:
        




buildMsg_PopupWindow();
        break;

      default:
        break}
  }

   function buildMsg_PopupWindow() {

    msg.data.type = "popup";
    var hWnd = null;
    
    interfaceFunctions.send = function() {
      chrome.windows.create(msg.data, function(createdWindow) {
        hWnd = createdWindow;
        UserMessage.activeMessages[self.updateId].hWnd = hWnd;

        

attachCallback(callbackAttacher_ById_OnWindowRemoved, hWnd.id, function(windowId) {
          customizedEvents.popupWindow.onMessageClosed.send([])});

        


attachCallback(callbackAttacher_ByTabId_OnRuntimeMessage, hWnd.tabs[0].id, function(runtimeMsg, sender, responseCB) {
          if (runtimeMsg && runtimeMsg.origin == "user_message_interface" && 
                RapportExtManagment.trustedMessageSenders.includes(sender.id)) {
            if (runtimeMsg.resultingEvent == "onclick") {
              customizedEvents.popupWindow.onElementClicked.send([runtimeMsg.resultingElementId, sender, responseCB])} else if (runtimeMsg.resultingEvent == "property_change_request") {
              if (runtimeMsg.propertyChange && runtimeMsg.propertyChange.tgt) {
                msg[runtimeMsg.propertyChange.tgt] = runtimeMsg.propertyChange.val}
            }
          }
        });

        

attachCallback(callbackAttacher_ById_OnWindowFocusChanged, hWnd.id, function(windowId) {

          

if (msg.persistent) {
            var isNewlyFocusedAlsoPersistentMsg = false;
            var activeMsg = null;
            for (var activeMsgId in UserMessage.activeMessages) {
              if (UserMessage.activeMessages.hasOwnProperty(activeMsgId)) {
                activeMsg = UserMessage.activeMessages[activeMsgId];
                if (activeMsg && (activeMsg.type == UserMessage.MESSAGE_TYPES.POPUP_WINDOW) && 
                      activeMsg.getPersistency() && activeMsg.hWnd && (activeMsg.hWnd.id == windowId)) {
                  isNewlyFocusedAlsoPersistentMsg = true;
                  break}
              }
            }
            if (!isNewlyFocusedAlsoPersistentMsg) {
              chrome.windows.update(hWnd.id, {focused: true}, function(wnd) {
                if (chrome.runtime.lastError) {  }
              })}
          }

          
if (msg.attentionRequired) {
            chrome.windows.update(hWnd.id, {drawAttention: true}, function(wnd) {
              if (chrome.runtime.lastError) {  }
            })}
        });

        customizedEvents.popupWindow.onMessageCreated.send([])})};

    interfaceFunctions.close = function() {
      

chrome.windows.remove(hWnd.id, function() {
        removeMappedListeners(["runtime", "windows"]);
        customizedEvents.popupWindow.onMessageCleared.send([])})};

    

self.setPersistency = function(persistencyValue) {
      msg.persistent = persistencyValue};

    self.getPersistency = function() {
      return msg.persistent};

    

self.setAttentionRequired = function(attentionRequired) {
      msg.attentionRequired = attentionRequired};

    self.getAttentionRequired = function() {
      return msg.attentionRequired};

    

self.events.onElementClicked = function(callback) {
      attachCallback(callbackAttacher_ByEvent_OnCustomizedEvent, 
        customizedEvents.popupWindow.onElementClicked, 
        callback)};

    


self.events.onMessageCleared = function(callback) {
      attachCallback(callbackAttacher_ByEvent_OnCustomizedEvent, 
        customizedEvents.popupWindow.onMessageCleared, 
        callback)};

    
self.events.onMessageClosed = function(callback) {
      attachCallback(callbackAttacher_ByEvent_OnCustomizedEvent, 
        customizedEvents.popupWindow.onMessageClosed, 
        function() {
          if (callback) {
            callback()}
          removeMappedListeners(["runtime", "windows"]);
          afterCloseRoutine()})};

    







self.events.onMessageClosed(null)}

   function buildMsg_BrowserBasedNotification() {

    interfaceFunctions.send = function() {
      chrome.notifications.create(self.id, msg.data, function() {
        

attachCallback(callbackAttacher_ById_OnNotificationClosed, self.id, function(notificationId, byUser) {
          customizedEvents.browserBasedNotifications.onMessageClosed.send([byUser])});

        customizedEvents.browserBasedNotifications.onMessageCreated.send([])})};

    interfaceFunctions.close = function() {
      chrome.notifications.clear(self.id, function() {
        customizedEvents.browserBasedNotifications.onMessageCleared.send([]);
        removeMappedListeners(["notifications"])})};

    self.events.onNotificationClicked = function(callback) {
      attachCallback(callbackAttacher_ById_OnNotificationClick, self.id, callback)};

    self.events.onNotificationButtonClicked = function(callback) {
      attachCallback(callbackAttacher_ById_OnNotificationButtonClick, self.id, callback)};

    self.events.onMessageCreated = function(callback) {
      attachCallback(callbackAttacher_ByEvent_OnCustomizedEvent, 
        customizedEvents.browserBasedNotifications.onMessageCreated, 
        callback)};

    
self.events.onMessageCleared = function(callback) {
      attachCallback(callbackAttacher_ByEvent_OnCustomizedEvent, 
        customizedEvents.browserBasedNotifications.onMessageCleared, 
        callback)};

    
self.events.onMessageClosed = function(callback) {
      attachCallback(callbackAttacher_ByEvent_OnCustomizedEvent, 
        customizedEvents.browserBasedNotifications.onMessageClosed, 
        function(byUser) {
          if (callback) {
            callback(byUser)}
          removeMappedListeners(["notifications"]);
          afterCloseRoutine()})};

    







self.events.onMessageClosed(null)}


    function targetedOnNotificationButtonClick_OnEvent(tgtNotificationId, thisNotificationId, buttonId, onButtonClickedCB) {
    if (thisNotificationId != tgtNotificationId) {
      return}

    onButtonClickedCB(thisNotificationId, buttonId)}

   function targetedOnNotificationClick_OnEvent(tgtNotificationId, thisNotificationId, onClickedCB) {
    if (thisNotificationId != tgtNotificationId) {
      return}

    onClickedCB(thisNotificationId)}

   function targetedOnNotificationClosed_OnEvent(tgtNotificationId, thisNotificationId, byUser, onNotificationClosedCB) {
    if (thisNotificationId != tgtNotificationId) {
      return}

    onNotificationClosedCB(thisNotificationId, byUser)}

   function targetedOnRuntimeMessage_OnEvent(tgtTabId, msg, sender, responseCB, OnRuntimeMessageCB) {
    if (tgtTabId != sender.tab.id) {
      return}

    OnRuntimeMessageCB(msg, sender, responseCB)}

   function targetedOnWindowRemoved_OnEvent(tgtWindowId, thisWindowId, onWindowClosedCB) {
    if (thisWindowId != tgtWindowId) {
      return}

    onWindowClosedCB(thisWindowId)}

   function targetedOnWindowFocusChanged_OnLostFocus(tgtWindowId, actualWindowId, onFocusChangedCB) {
    if (tgtWindowId == actualWindowId) {
      
return}

    onFocusChangedCB(actualWindowId)}

   function callbackAttacher_ById_OnNotificationButtonClick(onButtonClickCB) {
    var attacherById = function(tgtNotificationId) {
      var listener = function(actualNotificationId, actualButtonId) {
        targetedOnNotificationButtonClick_OnEvent(tgtNotificationId, actualNotificationId, actualButtonId, onButtonClickCB)};

      listenersAttached.notifications.onButtonClicked.push(listener);
      chrome.notifications.onButtonClicked.addListener(listener)};

    return attacherById}

   function callbackAttacher_ById_OnNotificationClick(onNotificationClickCB) {
    var attacherById = function(tgtNotificationId) {
      var listener = function(actualNotificationId) {
        targetedOnNotificationClick_OnEvent(tgtNotificationId, actualNotificationId, onNotificationClickCB)};

      listenersAttached.notifications.onClicked.push(listener);
      chrome.notifications.onClicked.addListener(listener)};

    return attacherById}

   function callbackAttacher_ById_OnNotificationClosed(onNotificationClosedCB) {
    var attacherById = function(tgtNotificationId) {
      var listener = function(actualNotificationId, byUser) {
        targetedOnNotificationClosed_OnEvent(tgtNotificationId, actualNotificationId, byUser, onNotificationClosedCB)};

      listenersAttached.notifications.onClosed.push(listener);
      chrome.notifications.onClosed.addListener(listener)};

    return attacherById}


   function callbackAttacher_ByTabId_OnRuntimeMessage(OnRuntimeMessageCB) {
    var attacherByTabId = function(tgtTabId) {
      var listener = function(msg, sender, responseCB) {
        targetedOnRuntimeMessage_OnEvent(tgtTabId, msg, sender, responseCB, OnRuntimeMessageCB)};

      listenersAttached.runtime.onMessage.push(listener);
      chrome.runtime.onMessage.addListener(listener)};

    return attacherByTabId}

   function callbackAttacher_ById_OnWindowRemoved(onWindowClosedCB) {
    var attacherById = function(tgtWindowId) {
      var listener = function(actualWindowId) {
        targetedOnWindowRemoved_OnEvent(tgtWindowId, actualWindowId, onWindowClosedCB)};

      listenersAttached.windows.onRemoved.push(listener);
      chrome.windows.onRemoved.addListener(listener)};

    return attacherById}

   function callbackAttacher_ById_OnWindowFocusChanged(onFocusChangedCB) {
    var attacherById = function(tgtWindowId) {
      var listener = function(actualWindowId) {
        targetedOnWindowFocusChanged_OnLostFocus(tgtWindowId, actualWindowId, onFocusChangedCB)};

      listenersAttached.windows.onFocusChanged.push(listener);
      chrome.windows.onFocusChanged.addListener(listener)};

    return attacherById}

   function callbackAttacher_ByEvent_OnCustomizedEvent(onCustomizedEventCB) {
    var attacherByEvent = function(event) {
      if (event) {
        event.setCallback(onCustomizedEventCB)}
    };

    return attacherByEvent}

   function attachCallback(attacher, identifier, callback) {
    attacher(callback)(identifier)}


    function removeMappedListeners(tgtTypes) {
    for (var type in listenersAttached) {

      if ((tgtTypes != null) && (!tgtTypes.includes(type))) {
        continue}

      if (listenersAttached.hasOwnProperty(type)) {
        for (var event in listenersAttached[type]) {
          if (listenersAttached[type].hasOwnProperty(event)) {
            for (var i = 0;i < listenersAttached[type][event].length;i++) {
              myLog("Clearing listener #" + i + " for chrome." + type + "." + "event");
              if (chrome[type][event] && chrome[type][event].removeListener) {
                chrome[type][event].removeListener(listenersAttached[type][event][i])}
            }
          }
        }
      }

    }
  }

   function myLog(msg) {
    debugLog("Messenger::" + msg)}

}




 UserMessage.generateIdNumber = (function() {
   var i = 0;
   var generatingFunc = function() { return i++};
   return generatingFunc})();

 UserMessage.getPathToMessageFile = function(msgFileName) {
  return chrome.runtime.getURL("src/background/resources/messaging/messages/" + msgFileName + ".html")};

 UserMessage.activeMessages = {};

UserMessage.MESSAGE_TYPES = {
  POPUP_WINDOW: "popup_window",
  BROWSER_BASED_NOTIFICATION: "browser_based_notification"
};

 UserMessage.existingMessages = {

  installRapportPrompt: {
    popupWindowType: {
      type: UserMessage.MESSAGE_TYPES.POPUP_WINDOW,
      updateId: "installation_prompt",
      persistent: true,
      data: {
        url: UserMessage.getPathToMessageFile("install_rapport_prompt"),
        width:1030,
        height: 346,
        left: 100,
        top: 100
      }
    }
  },

  
installRapportReminder: {
    popupWindowType: {
      type: UserMessage.MESSAGE_TYPES.POPUP_WINDOW,
      updateId: "installation_prompt",
      persistent: true,
      data: {
        url: UserMessage.getPathToMessageFile("install_rapport_reminder"),
        width:1030,
        height: 346,
        left: 100,
        top: 100
      }
    }
  },

  
installRapportRetry: {
    popupWindowType: {
      type: UserMessage.MESSAGE_TYPES.POPUP_WINDOW,
      updateId: "installation_prompt",
      persistent: true,
      data: {
        url: UserMessage.getPathToMessageFile("install_rapport_retry"),
        width:1030,
        height: 346,
        left: 100,
        top: 100
      }
    }
  },

  
installationSuccess: {
    popupWindowType: {
      type: UserMessage.MESSAGE_TYPES.POPUP_WINDOW,
      updateId: "installation_prompt",
      persistent: false,
      attentionRequired: true,
      data: {
        url: UserMessage.getPathToMessageFile("installation_success"),
        width: 495,
        height: 213,
        left: 100,
        top: 100
      }
    }
  }

  































};
