# Testing Guide — event_registration Module

## Quick Reference

```bash
# Run ALL module tests
ddev exec bash -c "cd /var/www/html && SIMPLETEST_DB='mysql://db:db@db:3306/db' vendor/bin/phpunit -c web/core/phpunit.xml.dist web/modules/custom/event_registration/tests/"

# Run only unit tests (fast, no DB)
ddev exec bash -c "cd /var/www/html && vendor/bin/phpunit -c web/core/phpunit.xml.dist web/modules/custom/event_registration/tests/src/Unit/"

# Run only kernel tests (needs DB)
ddev exec bash -c "cd /var/www/html && SIMPLETEST_DB='mysql://db:db@db:3306/db' vendor/bin/phpunit -c web/core/phpunit.xml.dist web/modules/custom/event_registration/tests/src/Kernel/"

# Run a single test file
ddev exec bash -c "cd /var/www/html && vendor/bin/phpunit -c web/core/phpunit.xml.dist web/modules/custom/event_registration/tests/src/Unit/RegistrationEventTest.php"

# Run a single test method
ddev exec bash -c "cd /var/www/html && SIMPLETEST_DB='mysql://db:db@db:3306/db' vendor/bin/phpunit -c web/core/phpunit.xml.dist --filter testCountsArePerEvent"

# Run by group
ddev exec bash -c "cd /var/www/html && SIMPLETEST_DB='mysql://db:db@db:3306/db' vendor/bin/phpunit -c web/core/phpunit.xml.dist --group event_registration"

# Verbose output (shows each test name)
ddev exec bash -c "cd /var/www/html && vendor/bin/phpunit -c web/core/phpunit.xml.dist -v web/modules/custom/event_registration/tests/src/Unit/"
```

---

## Test Inventory

### Unit Tests (`tests/src/Unit/`)

No Drupal bootstrap. Pure PHP. Runs in milliseconds.

| File | Tests | What It Covers |
|------|-------|---------------|
| `RegistrationEventTest.php` | 2 | Event class getters return correct values |
| `RegistrationEventsTest.php` | 3 | Event name constants, naming convention |

### Kernel Tests (`tests/src/Kernel/`)

Boots minimal Drupal with a real database. Tests service integration.

| File | Tests | What It Covers |
|------|-------|---------------|
| `RegistrationManagerTest.php` | 4 | Core CRUD: register, duplicates, list, count |
| `SettingsConfigTest.php` | 4 | Default config, updates, types, configure route |
| `EventDispatchTest.php` | 3 | Event dispatching, payload, multiple dispatches |
| `RegistrationIsolationTest.php` | 4 | Per-event data isolation, edge cases |

**Total: 20 tests**

---

## Drupal Test Types Explained

### Unit Tests

```
Speed:    ⚡ Fastest (~10ms per test)
DB:       ❌ No database
Drupal:   ❌ Not bootstrapped
Use for:  Pure logic, value objects, data classes, utilities
Base:     \Drupal\Tests\UnitTestCase
Location: tests/src/Unit/
```

**Key techniques:**
- `$this->createMock(SomeInterface::class)` — Create a fake object
- `$mock->method('foo')->willReturn('bar')` — Control what the fake returns
- `$this->assertSame($expected, $actual)` — Strict equality check

**When to use:** Testing classes that don't need Drupal services or database.

### Kernel Tests

```
Speed:    🏃 Medium (~500ms-2s per test)
DB:       ✅ Real database (in-memory)
Drupal:   ✅ Partial bootstrap (services, entities)
Use for:  Service logic, DB operations, config, entity queries
Base:     \Drupal\KernelTests\KernelTestBase
Location: tests/src/Kernel/
```

**Key techniques:**
- `protected static $modules = [...]` — Modules to install
- `$this->installEntitySchema('node')` — Create entity tables
- `$this->installSchema('mymod', ['table'])` — Create custom tables
- `$this->installConfig(['mymod'])` — Import default config
- `$this->container->get('service.id')` — Get a service

**When to use:** Testing anything that needs the database or service container.

### Functional Tests (not in this module yet)

```
Speed:    🐢 Slow (~5-30s per test)
DB:       ✅ Full database
Drupal:   ✅ Full bootstrap + HTTP server
Use for:  Page access, form submission, full user workflows
Base:     \Drupal\Tests\BrowserTestBase
Location: tests/src/Functional/
```

**Key techniques:**
- `$this->drupalLogin($user)` — Log in as a user
- `$this->drupalGet('/path')` — Visit a page
- `$this->submitForm($values, 'Submit')` — Fill and submit a form
- `$this->assertSession()->pageTextContains('text')` — Assert page content
- `$this->assertSession()->statusCodeEquals(200)` — Assert HTTP status

---

## Anatomy of a Test

```php
<?php

declare(strict_types=1);

namespace Drupal\Tests\event_registration\Unit;  // ← Namespace matches directory

use Drupal\Tests\UnitTestCase;

/**
 * Description of what this test class covers.
 *
 * @group event_registration    ← Group for filtering (required!)
 * @coversDefaultClass \Full\Class\Name  ← Links to source class
 */
class MyClassTest extends UnitTestCase {  // ← Must end with "Test"

  /**
   * Description of what this specific test checks.
   *
   * @covers ::methodName    ← Which method this test covers
   */
  public function testSomeBehavior(): void {  // ← Must start with "test"
    // 1. ARRANGE — Set up the scenario
    $input = 'some value';

    // 2. ACT — Execute the code being tested
    $result = doSomething($input);

    // 3. ASSERT — Verify the result
    $this->assertSame('expected', $result);
  }
}
```

---

## Common Assertions

| Assertion | What It Checks |
|-----------|---------------|
| `assertSame($a, $b)` | `$a === $b` (strict type + value) |
| `assertEquals($a, $b)` | `$a == $b` (loose comparison) |
| `assertTrue($x)` | `$x === true` |
| `assertFalse($x)` | `$x === false` |
| `assertNull($x)` | `$x === null` |
| `assertNotNull($x)` | `$x !== null` |
| `assertCount(N, $array)` | `count($array) === N` |
| `assertEmpty($x)` | `empty($x)` |
| `assertContains($needle, $haystack)` | Value exists in array |
| `assertArrayHasKey('key', $array)` | Key exists in array |
| `assertInstanceOf(Class::class, $obj)` | Object is of type |
| `assertStringContainsString('sub', $str)` | String contains substring |
| `assertStringStartsWith('pre', $str)` | String starts with prefix |
| `assertGreaterThan(N, $value)` | `$value > N` |
| `assertIsInt($x)` | `is_int($x)` |
| `assertIsBool($x)` | `is_bool($x)` |
| `assertIsString($x)` | `is_string($x)` |

**Prefer `assertSame()` over `assertEquals()`** — strict comparison catches
type bugs (e.g., `0 == ''` is true, but `0 === ''` is false).

---

## Testing Best Practices

1. **One assertion concept per test** — Test one behavior, not everything at once
2. **Descriptive names** — `testDuplicateCheckIsPerEvent` > `testDuplicate`
3. **Arrange-Act-Assert** — Set up, execute, verify (in that order)
4. **Test edge cases** — Empty arrays, zero counts, null values
5. **Don't test Drupal core** — Test YOUR code, not core functionality
6. **Keep tests independent** — Each test should work alone, not depend on others
7. **Use `@group`** — Always tag with your module name for easy filtering
8. **Use `@covers`** — Links tests to source code for coverage reports

---

## Troubleshooting

| Problem | Solution |
|---------|---------|
| `Class not found` | Check namespace matches directory structure |
| `Table not found` | Add `$this->installSchema()` in setUp() |
| `Module not found` | Add it to `protected static $modules` |
| `Config missing` | Add `$this->installConfig(['module'])` in setUp() |
| `SIMPLETEST_DB error` | Set the env var: `SIMPLETEST_DB='mysql://db:db@db:3306/db'` |
| `Permission denied` | Run inside DDEV: `ddev exec bash -c "..."` |
