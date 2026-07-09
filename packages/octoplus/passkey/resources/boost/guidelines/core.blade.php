## octoplus/passkey

A NativePHP Mobile plugin

### Installation

```bash
composer require octoplus/passkey
```

### PHP Usage (Livewire/Blade)

Use the `Passkey` facade:

@verbatim
<code-snippet name="Using Passkey Facade" lang="php">
use Octoplus\Passkey\Facades\Passkey;

// Execute the plugin functionality
$result = Passkey::execute(['option1' => 'value']);

// Get the current status
$status = Passkey::getStatus();
</code-snippet>
@endverbatim

### Available Methods

- `Passkey::execute()`: Execute the plugin functionality
- `Passkey::getStatus()`: Get the current status

### Events

- `PasskeyCompleted`: Listen with `#[OnNative(PasskeyCompleted::class)]`

@verbatim
<code-snippet name="Listening for Passkey Events" lang="php">
use Native\Mobile\Attributes\OnNative;
use Octoplus\Passkey\Events\PasskeyCompleted;

#[OnNative(PasskeyCompleted::class)]
public function handlePasskeyCompleted($result, $id = null)
{
    // Handle the event
}
</code-snippet>
@endverbatim

### JavaScript Usage (Vue/React/Inertia)

@verbatim
<code-snippet name="Using Passkey in JavaScript" lang="javascript">
import { passkey } from '@octoplus/passkey';

// Execute the plugin functionality
const result = await passkey.execute({ option1: 'value' });

// Get the current status
const status = await passkey.getStatus();
</code-snippet>
@endverbatim