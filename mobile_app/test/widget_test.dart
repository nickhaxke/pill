import 'package:flutter_test/flutter_test.dart';
import 'package:shms_mobile/core/api_client.dart';

void main() {
  test('ShmsApiClient normalizes server URLs cleanly', () {
    expect(
      ShmsApiClient.normalizeUrl('shms.pmfoundation.or.tz/'),
      'https://shms.pmfoundation.or.tz',
    );
    expect(
      ShmsApiClient.normalizeUrl('http://192.168.1.10:8000///'),
      'http://192.168.1.10:8000',
    );
  });
}
