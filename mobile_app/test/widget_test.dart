import 'package:flutter_test/flutter_test.dart';
import 'package:shms_mobile/services/config_service.dart';

void main() {
  test('ConfigService normalizes server URLs cleanly', () {
    expect(
      ConfigService.normalizeUrl('shms.pimifo.or.tz/'),
      'https://shms.pimifo.or.tz',
    );
    expect(
      ConfigService.normalizeUrl('http://192.168.1.5:8000///'),
      'http://192.168.1.5:8000',
    );
  });
}
