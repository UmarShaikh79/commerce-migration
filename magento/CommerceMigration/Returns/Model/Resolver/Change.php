<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Resolver;

use CommerceMigration\Returns\Model\GraphQl\Presenter;
use CommerceMigration\Returns\Model\GraphQl\Shopper;
use CommerceMigration\Returns\Model\GraphQl\Uid;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Service\HandlingService;
use CommerceMigration\Returns\Service\RequestService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Asks for a return, comments on it, adds or removes a tracking number.
 */
class Change implements ResolverInterface
{
    private Shopper $shopper;

    private Presenter $presenter;

    private Uid $uid;

    private RequestService $requests;

    private HandlingService $handling;

    private Returns $returns;

    public function __construct(
        Shopper $shopper,
        Presenter $presenter,
        Uid $uid,
        RequestService $requests,
        HandlingService $handling,
        Returns $returns
    ) {
        $this->shopper = $shopper;
        $this->presenter = $presenter;
        $this->uid = $uid;
        $this->requests = $requests;
        $this->handling = $handling;
        $this->returns = $returns;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $input = (array) ($args['input'] ?? []);
        try {
            switch ($field->getName()) {
                case 'requestReturn':
                    return $this->request($context, $input);
                case 'addReturnComment':
                    $rma = $this->shopper->rma($context, $this->uid->decode((string) $input['return_uid']));
                    $this->handling->customerComment($rma, (string) $input['comment_text']);

                    return ['return' => $this->presenter->present($rma)];
                case 'addReturnTracking':
                    return $this->addTracking($context, $input);
                default:
                    return $this->removeTracking($context, $input);
            }
        } catch (GraphQlInputException $exception) {
            throw $exception;
        } catch (LocalizedException $exception) {
            if ($exception instanceof \GraphQL\Error\ClientAware) {
                throw $exception;
            }

            throw new GraphQlInputException(__($exception->getMessage()));
        }
    }

    private function request($context, array $input): array
    {
        $order = $this->shopper->order($context, $this->uid->decode((string) $input['order_uid']));
        $lines = [];
        foreach ((array) $input['items'] as $item) {
            $line = ['qty' => (float) $item['quantity_to_return']];
            foreach ((array) ($item['entered_custom_attributes'] ?? []) as $entered) {
                $line[(string) $entered['attribute_code']] = (string) $entered['value'];
            }

            foreach ((array) ($item['selected_custom_attributes'] ?? []) as $selected) {
                $line[(string) $selected['attribute_code']] = (string) $this->uid->decode((string) $selected['value']);
            }

            $lines[$this->uid->decode((string) $item['order_item_uid'])] = $line;
        }

        $rma = $this->requests->create(
            $order,
            $lines,
            (string) ($input['comment_text'] ?? ''),
            (string) ($input['contact_email'] ?? '')
        );

        return ['return' => $this->presenter->present($rma)];
    }

    private function addTracking($context, array $input): array
    {
        $rma = $this->shopper->rma($context, $this->uid->decode((string) $input['return_uid']));
        $carrier = $this->uid->text((string) $input['carrier_uid']);
        $this->handling->addTrack($rma, $carrier, (string) $input['tracking_number'], false);
        $tracks = $this->returns->tracks($rma->id);

        return [
            'return' => $this->presenter->present($rma),
            'return_shipping_tracking' => $this->presenter->track(end($tracks)),
        ];
    }

    private function removeTracking($context, array $input): array
    {
        $trackId = $this->uid->decode((string) $input['return_shipping_tracking_uid']);
        foreach ($this->returns->listed(['customer_id' => $this->shopper->id($context)]) as $row) {
            foreach ($this->returns->tracks((int) $row['entity_id']) as $track) {
                if ($track->id !== $trackId || $track->byAdmin) {
                    continue;
                }

                $this->returns->deleteTrack($track->rmaId, $trackId, false);

                return ['return' => $this->presenter->present($this->returns->find($track->rmaId))];
            }
        }

        throw new GraphQlInputException(__('There is no such tracking number to remove.'));
    }
}
