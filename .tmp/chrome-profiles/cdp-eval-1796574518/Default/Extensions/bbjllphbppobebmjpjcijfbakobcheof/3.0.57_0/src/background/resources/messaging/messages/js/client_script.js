





var USER_MESSAGE_INTERFACE = {
  CLASSES: {
    CLICKABLE_ELEMENT: {
      NORMAL: {
        ID: "umi_clickable",
        CLASS_NAME: "userMessageInterface_ClickableElement"
      },
      TERMINAL: {
        ID: "umi_clickable_terminal",
        CLASS_NAME: "userMessageInterface_ClickableElement_Terminal"
      }
    }
  },

  PROPERTIES: {
    VALUES: {
      PERSISTENCY: "persistent",
      ATTENTION_REQUIRED: "attentionRequired"
    }
  },

  ACTIONS: {
    setMsgProperty: function(property, propertyValue) {
      chrome.runtime.sendMessage({
        origin:"user_message_interface",
        resultingEvent: "property_change_request",
        propertyChange: { tgt: property, val: propertyValue }
      })},
    refreshStrings: function() {
      I18N_INTERFACE.injectLocalizedStringsToHTML()}
  }
};


function initUMI_ClickableElement(type) {
  var elementsToCapture = document.getElementsByClassName(type.CLASS_NAME);
  for (var i = 0;i < elementsToCapture.length;i++) {

    

(function setMessageSender(element) {
      var onClickFunc = function() {
        chrome.runtime.sendMessage({
          origin:"user_message_interface",
          resultingElementId: element.id,
          resultingEvent: "onclick"
        });
        
        if (type.ID == USER_MESSAGE_INTERFACE.CLASSES.CLICKABLE_ELEMENT.TERMINAL.ID) {
          element.removeEventListener("click", onClickFunc)}
      };

      element.addEventListener("click", onClickFunc)})(elementsToCapture[i])}
}

function initalization_I18N() {
  var i18nAPIScript = document.createElement('script');
  i18nAPIScript.src = chrome.extension.getURL("src/global/i18n.js");
  i18nAPIScript.addEventListener("load", function() {
    I18N_INTERFACE.injectLocalizedStringsToHTML()});
  document.head.appendChild(i18nAPIScript)}

function initalization_UserMessageInterface() {
  initUMI_ClickableElement(USER_MESSAGE_INTERFACE.CLASSES.CLICKABLE_ELEMENT.NORMAL);
  initUMI_ClickableElement(USER_MESSAGE_INTERFACE.CLASSES.CLICKABLE_ELEMENT.TERMINAL)}


window.addEventListener("load", function() {
  initalization_I18N();
  initalization_UserMessageInterface()});
