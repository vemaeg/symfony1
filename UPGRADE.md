Upgrading to PHP 8.6
====================

PHP 8.6 enables `session.use_strict_mode` and `session.cookie_httponly` by
default and sets `session.cookie_samesite` to `Lax`. `sfSessionStorage` inherits
the PHP cookie defaults unless `session_cookie_httponly` or
`session_cookie_samesite` is set in `factories.yml`. Review applications that
read the session cookie from JavaScript or rely on cross-site POST requests.

With strict mode enabled, database session storage replaces unknown session IDs
instead of creating records for them. Custom `sfDatabaseSessionStorage`
subclasses using a non-PDO backend must implement `sessionValidateId($id)` to
check whether a record exists without creating it. Do not use `sessionRead()`
for this check. Regenerating a session with `regenerate(true)` now leaves the
old ID invalid.

On PHP 8.6, `sfCultureInfo` uses the `intl` extension's `Collator` to order
country, currency and language names. Without `intl` it uses binary string
ordering. Both may differ from the previous system locale ordering.

Information
===========

All tests of 1.4 release pass without any change of excepted values and none of them have been removed.

Warning
=======

Plugin
------

The sfPropelPlugin has been removed.  
Use the [sfPropelORMPlugin](https://github.com/propelorm/sfPropelORMPlugin) if you want to use the great Propel ORM.

Form
----

The `trim` option of `sfValidatorBase` is now set to `true` by default.

The method `sfForm::embedFormForForeach` have been removed.

Due to the new embed form enhancements:

* The form is not cloned anymore when it you embed it
* You cannot embed the same `sfForm` instance twice or more into an `sfForm`.
* You cannot added the same `sfValidatorErrorSchema` instance twice or more into an `sfValidatorErrorSchema`.
* The method `sfValidatorErrorSchema::addErrors` only accept an `sfValidatorErrorSchema` instance as argument.
+ The `sfValidatorErrorSchema` constructor no longer accept an array of errors as second argument.

Doctrine & Project configuration
--------------------------------

Previously, you were able to configure doctrine in your `/config/ProjectConfiguration.class.php` using the method `configureDoctrine`.
This method isn't called anymore. You now need to connect to the `doctrine.configure` event:

```php
<?php
// ...

class ProjectConfiguration extends sfProjectConfiguration
{
  public function setup()
  {
    // ...

    $this->dispatcher->connect('doctrine.configure', array($this, 'configureDoctrineEvent'));
  }

  public function configureDoctrineEvent(sfEvent $event)
  {
    $manager = $event->getSubject();

    // configure what ever you want on the doctrine manager
    $manager->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, false);
  }
}
```
