 

var newBody = document.createElement("body");
newBody.innerHTML = `
<DIV class="border-div">
  <DIV class="sandwatch-shape-container">
    <IMG src="imgs/logos/shield_mini_play.png"/>
  </DIV>
  <DIV class="header-txt-container">
    <B><SPAN class="I18NInterface_LocalizedString" data-string-props="{'primary': {'target': 'chrome', 'stringName': 'IBMSecurity', 'stringSubs': ['ProductName']}}"></SPAN></B>
    <SPAN class="I18NInterface_LocalizedString" data-string-props="{'primary': {'target': 'chrome', 'stringName': 'InstallationTracking_1'}}"></SPAN>
  </DIV>
  <DIV class="sub-msg-container">
    <SPAN class="sub-msg">
      <P class="I18NInterface_LocalizedString" data-string-props="{'primary': {'target': 'chrome', 'stringName': 'InstallationTracking_2'}}"></P>
    </SPAN>
  </DIV>
  <DIV class="advisor-container">
    <P class="I18NInterface_LocalizedString" data-string-props="{'primary': {'target': 'chrome', 'stringName': 'InstallationTracking_3'}}"></P>
  </DIV>
</DIV>
`



window.addEventListener("load", function() {
  var installButton = document.getElementById("userGesture_openDownloadedFile");
  installButton.addEventListener("click", function() {

    



















var bodyElement = document.getElementsByTagName("BODY")[0];
    var htmlElement = bodyElement.parentNode;
    htmlElement.removeChild(bodyElement);
    htmlElement.appendChild(newBody);
    USER_MESSAGE_INTERFACE.ACTIONS.refreshStrings();

    
document.getElementsByTagName("body")[0].style.backgroundColor = "#dee1e6";
    window.resizeTo(495,213);

    
USER_MESSAGE_INTERFACE.ACTIONS.setMsgProperty(
      USER_MESSAGE_INTERFACE.PROPERTIES.VALUES.PERSISTENCY, 
      false);
    
    
USER_MESSAGE_INTERFACE.ACTIONS.setMsgProperty(
      USER_MESSAGE_INTERFACE.PROPERTIES.VALUES.ATTENTION_REQUIRED, 
      true)})});
