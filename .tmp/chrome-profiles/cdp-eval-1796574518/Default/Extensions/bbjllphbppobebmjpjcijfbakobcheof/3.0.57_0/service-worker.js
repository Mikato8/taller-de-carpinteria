


console.log("This prints to the console from the 'service_worker.js'")


try {
	importScripts('src/global/i18n.js')
} catch (e) {
  	console.log("Failed to load i18n.js:", e)}
try {
	importScripts('src/background/resources/customized_event.js')
} catch (e) {
  	console.log("Failed to load customized_event.js:", e)}
try {
	importScripts('src/background/resources/messaging/messenger.js')
} catch (e) {
  	console.log("Failed to load messenger.js:", e)}
try {
	importScripts('src/background/global/env.js')
} catch (e) {
  	console.log("Failed to load env.js:", e)}
try {
	importScripts('src/background/global/utils.js')
} catch (e) {
  	console.log("Failed to load utils.js:", e)}
try {
	importScripts('src/background/global/language.js')
} catch (e) {
  	console.log("Failed to load language.js:", e)}
try {
	importScripts('src/background/worker/extension_worker.js')
} catch (e) {
  	console.log("Failed to load extension_worker.js:", e)}
try {
	importScripts('src/background/resources/downloader.js')
} catch (e) {
  	console.log("Failed to load downloader.js:", e)}
try {
	importScripts('src/background/resources/rapport_installation.js')
} catch (e) {
  	console.log("Failed to load rapport_installation.js:", e)}
try {
	importScripts('src/background/resources/ext_managment.js')
} catch (e) {
  	console.log("Failed to load ext_managment.js:", e)}
try {
	importScripts('src/background/main.js')
} catch (e) {
  	console.log("Failed to load main.js:", e)}




