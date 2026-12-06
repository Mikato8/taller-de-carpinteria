 

 var conf = {
  string_constants: {
    protected: {
      tooltip: "Protected site"
    },
    not_protected: {
      tooltip: "Unprotected site"
    }
  },
  is_release: false,
  is_invisible_mode: false,
  features: {
    logo_detection: {
      enabled: false
    }
  }
};

 
const BrowserType = {
  CHROME: "Google Chrome",
  FIREFOX: "Mozilla Firefox",
  OPERA: "Opera",
  EDGE_CHROMIUM: "Microsoft Edge (Chromium-based)",
  EDGE_LEGACY: "Microsoft Edge (Legacy)",
  SAFARI: "Apple Safari",
  UNKNOWN: "Unknown Browser"
};


async function getBrowserType() 
{
  if (typeof browser !== "undefined" && browser.runtime.getBrowserInfo) 
  {
    const info = await browser.runtime.getBrowserInfo();
    if (info.name === "Firefox")
      return BrowserType.FIREFOX;
    else if (info.name === "Opera")
      return BrowserType.OPERA;
    else if (info.name === "Edge")
      return BrowserType.EDGE_CHROMIUM;
    else if (info.name === "Chrome")
      return BrowserType.CHROME} 
  else if (typeof chrome !== "undefined") 
  {
    if (navigator.userAgent.indexOf("Edg") > -1) 
        return BrowserType.EDGE_CHROMIUM;
    else if (navigator.userAgent.indexOf("OPR") > -1) 
        return BrowserType.OPERA;
    else if (navigator.userAgent.indexOf("Chrome") > -1) 
        return BrowserType.CHROME}
  return BrowserType.UNKNOWN}


let browserType;


getBrowserType().then(type => {  browserType = type});

 var backendName = (browserType === BrowserType.EDGE_LEGACY) ? "com.trusteer.rapportHelperEdge" : "com.trusteer.rapport_helper";

var backend = null;
var backendIsConnected = false;       
var backendWasConnected = false;      
var backendWasDisconnected = false;   
var workerInitializationStatusEnum = {
    AWAITS_INITIALIZATION: "awaits",
    STARTED: "started",
    COMPLETED: "completed"
};

var workerInitializationStatus = workerInitializationStatusEnum.AWAITS_INITIALIZATION;


 var rapportServiceStatusEnum = {
    STOPPED: "stopped",
    STARTED: "started"
};

var rapportServiceStatus = rapportServiceStatusEnum.STOPPED;



 var BrowserWindow= "2128506";
var kHTTPS =/^https/;

