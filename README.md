# phpstan-no-calls-through-a-name-held-in-a-variable

A PHPStan rule that reports a call whose function, method or class is named by a value (a string, an array, `callable`, `mixed` or an invokable object) rather than in the code, so PHPStan can't follow it to a declaration. Each error names the expression and the type PHPStan gives it, and its tip gives the fix for that case: the one function, method or class the value always names, a `match` on an enum over the ones it can name, or a `Closure` parameter or property.

## Installation

```sh
composer require --dev ianflanagan1/phpstan-no-calls-through-a-name-held-in-a-variable
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the rule is enabled automatically. Otherwise, include it in your `phpstan.neon`:

```neon
includes:
    - vendor/ianflanagan1/phpstan-no-calls-through-a-name-held-in-a-variable/rules.neon
```

Requires PHP 8.3+ and PHPStan 2.1+.

## What it reports

Identifier: `call.nameInVariable`.

A function call through a value that isn't a `Closure`, and a first-class callable made from one:

```php
function run(string $handler): void
{
    $handler();
    // `$handler` is called by a name it holds (`string`), which PHPStan can't follow to a declaration.
    // Tip: Declare the parameter `Closure $handler`, and have callers pass a first-class callable such as
    // `strlen(...)` or `$this->handle(...)`. Don't pass the name to `Closure::fromCallable()`, which calls
    // through the same name.

    $fromName = $handler(...);
    // `$handler(...)` makes a `Closure` from a name `$handler` holds (`string`), which PHPStan can't follow
    // to a declaration.
}

$name = 'strlen';
$name('x');
// `$name` is called by a name it holds (`'strlen'`), which PHPStan can't follow to a declaration.
// Tip: `$name` is always `'strlen'`: call `strlen()` by name.

$handler();   // where $handler is a Handler, a class with __invoke()
// `$handler` (`Handler`) is called as a function, which runs its `__invoke()` without naming it.
// Tip: Give `Handler` a method named for what it does in place of `__invoke()`, and call it by that name,
// such as `$handler->handle()`. If callers pass different functions, take a `Closure` instead.
```

A callee held in a property gets "Declare the property `Closure $handler`, and build it from a first-class callable …", and one held in any other expression "Make `$either` a `Closure`, built from a first-class callable …".

A method call through a method name held in a value, with `->`, `?->` or `::`, and its first-class callable:

```php
$order->$action();
// `$order->$action()` calls the method named by `$action` (`string`), which PHPStan can't follow to a
// declaration.
// Tip: Match an enum to each method call, with no default arm (`Action::Save => $order->save()`).

$action = $remove ? 'delete' : 'save';
$order->$action();
// Tip: Match an enum to each method call, with no default arm: `Action::Delete => $order->delete()`,
// `Action::Save => $order->save()`.

Order::$make();   // where $make is always 'create'
// `\App\Order::$make()` calls the static method named by `$make` (`'create'`), which PHPStan can't
// follow to a declaration.
// Tip: `$make` is always `'create'`: call `\App\Order::create()`.
```

`new` and a static call on a class named by a value:

```php
new $class();
// `new $class()` builds the class named by `$class` (`string`), which PHPStan can't follow to a
// declaration.
// Tip: If this code knows every class, match an enum to `new A()`, `new B()`, with no default arm. If
// callers supply the classes, take an instance, or a factory `Closure`, built by the entrypoint.

$class::create();
// `$class::create()` calls a static method of the class named by `$class` (`string`), which PHPStan
// can't follow to a declaration.

$class = $invoice ? Invoice::class : Order::class;
new $class();
// Tip: This code knows every class: match an enum to `new \App\Invoice()`, `new \App\Order()`, with no
// default arm.

$order::create();
// `$order::create()` calls a static method of whatever class `$order` has (`App\Order`), not a class
// named in the code.
// Tip: `$order` is always `App\Order`: write `\App\Order::create()`.
```

`$class::$method()` is reported twice, once for the class and once for the method.

`call_user_func()` and `call_user_func_array()` whose function is neither a `Closure` nor a literal:

```php
call_user_func($handler, 1);
// `call_user_func()` calls `$handler` by a name it holds (`string`), which PHPStan can't follow to a
// declaration.
// Tip: Declare the parameter `Closure $handler`, and have callers pass a first-class callable such as
// `strlen(...)` or `$this->handle(...)`. Don't pass the name to `Closure::fromCallable()`, which calls
// through the same name. Then call `$handler()` itself in place of `call_user_func()`.

call_user_func(...$arguments);
// `call_user_func()` takes the function it calls from the unpacked `$arguments`, which PHPStan can't
// follow to a declaration.
// Tip: Take the function as a `Closure` of its own, and call it directly with the rest unpacked
// (`$handler(...$arguments)`).
```

`Closure::fromCallable()` whose argument is neither a `Closure` nor a literal:

```php
$name = 'strlen';
Closure::fromCallable($name);
// `Closure::fromCallable()` makes a `Closure` from a name `$name` holds (`'strlen'`), which PHPStan can't
// follow to a declaration.
// Tip: `$name` is always `'strlen'`: pass `strlen(...)`.

Closure::fromCallable($handler);
// Tip: Declare the parameter `Closure $handler`, and have callers pass a first-class callable such as
// `strlen(...)` or `$this->handle(...)`. Then drop `Closure::fromCallable()`, which a `Closure` doesn't need.
```

An argument passed to a `callable` parameter of PHP's or a package's function, method or constructor (a package's code is any under a `vendor/` directory) that is neither a `Closure` nor a literal:

```php
usort($items, $compare);
// `usort()` calls `$compare` by a name it holds (`string`), which PHPStan can't follow to a declaration.
// Tip: Declare the parameter `Closure $compare`, and have callers pass a first-class callable such as
// `strlen(...)` or `$this->handle(...)`. Don't pass the name to `Closure::fromCallable()`, which calls
// through the same name.

$name = 'strcmp';
usort($items, $name);
// Tip: `$name` is always `'strcmp'`: pass `strcmp(...)`.

new CallbackFilterIterator($iterator, $accept);
// `CallbackFilterIterator::__construct()` calls `$accept` by a name it holds (`string`), …
```

A `callable` parameter of this project's own code isn't reported here: no parameter of its own should be `callable`.

## What it allows

```php
$closure();                        // $closure is a Closure, Closure(int): string among them
(fn (): int => 1)();
$length = strlen(...);
$length('x');
($this->handler)();                // a Closure property
new static();
new self();
static::create();
new class () {};
call_user_func($closure);
call_user_func('strlen', 'x');     // a string literal
call_user_func([$order, 'save']);  // an array literal whose method is a string literal
call_user_func([Order::class, 'create']);
Closure::fromCallable($closure);   // and a literal, as call_user_func() takes one
usort($items, strcmp(...));        // a Closure, or a literal, passed to a callable parameter
array_map(null, $items, $other);   // null, where the parameter takes it
Assert::assertThat($ok, $isTrue);  // a parameter typed as a class, here PHPUnit's Constraint, though it has __invoke()
```

A function of the project's own named `call_user_func` is not PHP's, and is not reported.

## Development

The tools come from [devbox](https://www.jetify.com/devbox) and the tasks from [Task](https://taskfile.dev):

```sh
devbox run -- task setup   # once after cloning: install the Composer dependencies and turn on the git pre-commit hook
devbox run -- task check   # PHP-CS-Fixer, PHPStan and PHPUnit, failing on any problem
```

Before each commit the hook runs `task pre-commit`, which formats with PHP-CS-Fixer, then runs PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.

The tests in `tests/` are built on PHPStan's `RuleTestCase`, with fixture files in `tests/data/`. The fixtures break the rule on purpose, so PHPStan and PHP-CS-Fixer skip them.

## License

MIT
