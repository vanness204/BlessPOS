class ApiConfig {
  // Change this to the computer's LAN IPv4 address when using a physical phone.
  static const String serverHost = '192.168.105.17';
  static const int serverPort = 8010;

  static const String overrideBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String defaultBaseUrl = 'http://$serverHost:$serverPort/api/v1';
}
